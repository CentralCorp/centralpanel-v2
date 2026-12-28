<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use App\Support\QrCodeSvg;
use App\Support\TotpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $pendingSecret = null;
        $pendingFormatted = null;
        $qrSvg = null;
        $otpAuthUri = null;

        if (!$user->hasTwoFactorEnabled()) {
            $pendingSecret = (string) $request->session()->get('two_factor_setup_secret', '');
            if ($pendingSecret === '') {
                $pendingSecret = TotpService::generateSecret();
                $request->session()->put('two_factor_setup_secret', $pendingSecret);
            }
            $pendingFormatted = TotpService::formatSecret($pendingSecret);
            $otpAuthUri = TotpService::getOtpAuthUri(
                (string) config('app.name', 'CentralCorp Panel'),
                $user->email,
                $pendingSecret
            );
            $qrSvg = QrCodeSvg::render($otpAuthUri, 200, 4);
        }

        $recoveryCodes = $request->session()->get('new_recovery_codes');

        return view('admin.profile', compact(
            'user',
            'pendingSecret',
            'pendingFormatted',
            'qrSvg',
            'otpAuthUri',
            'recoveryCodes'
        ));
    }

    public function update(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'current_password' => 'nullable|string',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if (!empty($validated['password'])) {
            if (empty($validated['current_password']) || !Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors(['current_password' => __('messages.profile.current_password_invalid')]);
            }
        }

        $data = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];
        if (!empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        AuditLogger::log(
            'profile.updated',
            'Updated profile' . (!empty($validated['password']) ? ' and password' : ''),
            'user',
            $user->id,
            ['password_changed' => !empty($validated['password'])],
            'info',
            $user
        );

        return redirect()->route('admin.profile')->with('success', __('messages.profile.updated'));
    }

    public function enableTwoFactor(Request $request)
    {
        $user = $request->user();
        $secret = (string) $request->session()->get('two_factor_setup_secret', '');

        if ($secret === '') {
            return redirect()->route('admin.profile')->with('error', __('messages.two_factor.setup_expired'));
        }

        $request->validate([
            'code' => 'required|string|max:16',
        ]);

        $step = TotpService::verifyCode($secret, (string) $request->input('code'), 1);
        if ($step === null) {
            AuditLogger::log(
                'auth.2fa_enable_failed',
                'Failed 2FA activation due to invalid verification code',
                'user',
                $user->id,
                null,
                'warning',
                $user
            );

            return redirect()->route('admin.profile')->withErrors(['two_factor_code' => __('messages.two_factor.invalid_code')]);
        }

        $plainCodes = TotpService::generateRecoveryCodes(8);
        $hashedCodes = array_map(static fn (string $c): string => Hash::make($c), $plainCodes);

        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => $hashedCodes,
            'two_factor_confirmed_at' => now(),
            'two_factor_last_step' => $step,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');
        $request->session()->put('two_factor_passed_user_id', (int) $user->id);

        AuditLogger::log(
            'auth.2fa_enabled',
            'Enabled TOTP two-factor authentication',
            'user',
            $user->id,
            null,
            'success',
            $user
        );

        return redirect()->route('admin.profile')
            ->with('success', __('messages.two_factor.enabled'))
            ->with('new_recovery_codes', $plainCodes);
    }

    public function regenerateRecoveryCodes(Request $request)
    {
        $user = $request->user();
        if (!$user->hasTwoFactorEnabled()) {
            return redirect()->route('admin.profile');
        }

        $request->validate([
            'current_password' => 'required|string',
        ]);

        if (!Hash::check((string) $request->input('current_password'), $user->password)) {
            return redirect()->route('admin.profile')->withErrors(['recovery_password' => __('messages.profile.current_password_invalid')]);
        }

        $plainCodes = TotpService::generateRecoveryCodes(8);
        $hashedCodes = array_map(static fn (string $c): string => Hash::make($c), $plainCodes);

        $user->forceFill([
            'two_factor_recovery_codes' => $hashedCodes,
        ])->save();

        AuditLogger::log(
            'auth.2fa_recovery_regenerated',
            'Regenerated 2FA recovery codes',
            'user',
            $user->id,
            null,
            'info',
            $user
        );

        return redirect()->route('admin.profile')
            ->with('success', __('messages.two_factor.recovery_regenerated'))
            ->with('new_recovery_codes', $plainCodes);
    }

    public function disableTwoFactor(Request $request)
    {
        $user = $request->user();
        if ($user->isTwoFactorRequired()) {
            return redirect()->route('admin.profile')->with('error', __('messages.two_factor.cannot_disable_required'));
        }

        $request->validate([
            'current_password' => 'required|string',
        ]);

        if (!Hash::check((string) $request->input('current_password'), $user->password)) {
            return redirect()->route('admin.profile')->withErrors(['disable_password' => __('messages.profile.current_password_invalid')]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_last_step' => null,
        ])->save();

        $request->session()->forget('two_factor_setup_secret');

        AuditLogger::log(
            'auth.2fa_disabled',
            'Disabled TOTP two-factor authentication',
            'user',
            $user->id,
            null,
            'warning',
            $user
        );

        return redirect()->route('admin.profile')->with('success', __('messages.two_factor.disabled'));
    }
}
