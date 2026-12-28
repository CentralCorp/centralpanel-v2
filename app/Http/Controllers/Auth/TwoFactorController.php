<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class TwoFactorController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.index');
        }

        if ((int) $request->session()->get('two_factor_passed_user_id') === (int) $user->id) {
            return redirect()->route('admin.index');
        }

        return view('auth.two-factor-challenge');
    }

    public function verify(Request $request)
    {
        $user = $request->user();
        if (!$user || !$user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.index');
        }

        $request->validate([
            'code' => 'required|string|max:32',
        ]);

        $raw = trim((string) $request->input('code'));
        $normalizedRecovery = strtoupper($raw);

        // 1. Try TOTP verification first (with replay protection)
        $step = TotpService::verifyCode(
            (string) $user->two_factor_secret,
            $raw,
            1,
            null,
            $user->two_factor_last_step
        );

        if ($step !== null) {
            $user->forceFill(['two_factor_last_step' => $step])->save();
            $request->session()->put('two_factor_passed_user_id', (int) $user->id);
            $request->session()->regenerate();

            AuditLogger::log(
                'auth.2fa_passed',
                'Passed TOTP 2FA verification',
                'user',
                $user->id,
                null,
                'success',
                $user
            );

            return redirect()->intended(route('admin.index'));
        }

        // 2. Fallback to single-use recovery code
        $recoveryHashes = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
        foreach ($recoveryHashes as $idx => $hash) {
            if (is_string($hash) && Hash::check($normalizedRecovery, $hash)) {
                unset($recoveryHashes[$idx]);
                $user->forceFill(['two_factor_recovery_codes' => array_values($recoveryHashes)])->save();
                $request->session()->put('two_factor_passed_user_id', (int) $user->id);
                $request->session()->regenerate();

                AuditLogger::log(
                    'auth.2fa_recovery_used',
                    'Passed 2FA verification using a recovery code',
                    'user',
                    $user->id,
                    ['remaining_codes' => count($recoveryHashes)],
                    'warning',
                    $user
                );

                return redirect()->intended(route('admin.index'))
                    ->with('warning', __('messages.two_factor.recovery_used_warning', ['count' => count($recoveryHashes)]));
            }
        }

        AuditLogger::log(
            'auth.2fa_failed',
            'Failed 2FA verification challenge',
            'user',
            $user->id,
            null,
            'danger',
            $user
        );

        return back()->withErrors(['code' => __('messages.two_factor.invalid_code')]);
    }
}
