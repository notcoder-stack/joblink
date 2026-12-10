<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Inertia\Inertia;
use Inertia\Response;

class PasswordResetController extends Controller
{
    public function request(Request $request): Response
    {
        return Inertia::render('Auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]);
    }

    public function email(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        Password::sendResetLink($credentials);

        return to_route('password.request')->with(
            'status',
            __('If an account exists for that email address, we will send you a password reset link.'),
        );
    }

    public function reset(Request $request, string $token): Response
    {
        $email = $request->query('email');

        return Inertia::render('Auth/ResetPassword', [
            'email' => is_string($email) ? $email : '',
            'token' => $token,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = DB::transaction(function () use ($credentials) {
            // Keep the token single-use if two reset submissions arrive together.
            $table = Config::string('auth.passwords.'.Password::getDefaultDriver().'.table');
            DB::table($table)->where('email', $credentials['email'])->lockForUpdate()->first();

            return Password::reset($credentials, function (User $user, string $password): void {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                DB::afterCommit(fn () => event(new PasswordReset($user)));
            });
        }, attempts: 3);

        if ($status !== Password::PasswordReset) {
            return back()->withErrors(['email' => __(Password::InvalidToken)]);
        }

        return to_route('login')->with('status', __(Password::PasswordReset));
    }
}
