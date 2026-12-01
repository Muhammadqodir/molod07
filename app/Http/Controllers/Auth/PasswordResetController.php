<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Forgot password" flow: request a link by e-mail, then set a new password.
 */
class PasswordResetController extends Controller
{
    public function showRequestForm()
    {
        return view('pages.forgot-password');
    }

    public function sendLink(Request $request)
    {
        $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            [
                'email.required' => 'Укажите e-mail.',
                'email.email' => 'Укажите корректный e-mail.',
            ]
        );

        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            report($e);

            return back()->withInput()->withErrors([
                'email' => 'Не удалось отправить письмо. Попробуйте позже или обратитесь в поддержку.',
            ]);
        }

        // Same answer whether or not the account exists (and when throttled),
        // so the form can't be used to find out who is registered.
        return back()->with(
            'status',
            'Если аккаунт с таким e-mail существует, мы отправили на него письмо со ссылкой для сброса пароля. '
            . 'Ссылка действует 60 минут. Проверьте также папку «Спам».'
        );
    }

    public function showResetForm(Request $request, string $token)
    {
        return view('pages.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'token.required' => 'Ссылка недействительна. Запросите новую.',
            'email.required' => 'Укажите e-mail.',
            'email.email' => 'Укажите корректный e-mail.',
            'password.required' => 'Введите новый пароль.',
            'password.min' => 'Новый пароль должен содержать не менее 8 символов.',
            'password.confirmed' => 'Новый пароль и подтверждение не совпадают.',
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->password = Hash::make($password);
                $user->setRememberToken(Str::random(60));
                $user->save();

                // Sign the account out everywhere: old sessions and "remember me" cookies stop working.
                if (config('session.driver') === 'database') {
                    DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
                }

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('success', 'Пароль изменён. Войдите с новым паролем.');
        }

        return back()->withInput($request->only('email'))->withErrors([
            'email' => 'Ссылка для сброса пароля недействительна или устарела. Запросите новую.',
        ]);
    }
}
