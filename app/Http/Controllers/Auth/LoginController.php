<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;

class LoginController extends Controller
{
    use AuthenticatesUsers;

    protected $redirectTo = '/admin';

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
    }

    protected function authenticated(Request $request, $user)
    {
        $user->forceFill([
            'last_login_at' => now(),
            'last_login_ip' => $request->ip(),
        ])->save();

        AuditLogger::log(
            'auth.login',
            'Successful panel login',
            'user',
            $user->id,
            ['two_factor_enabled' => $user->hasTwoFactorEnabled()],
            'success',
            $user,
            $user->email,
            $request
        );

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->forget('two_factor_passed_user_id');

            return redirect()->route('two-factor.challenge');
        }

        $request->session()->put('two_factor_passed_user_id', (int) $user->id);

        if ($user->isTwoFactorRequired()) {
            return redirect()->route('admin.profile')
                ->with('warning', __('messages.two_factor.setup_required_flash'));
        }

        return redirect()->intended($this->redirectPath());
    }
}
