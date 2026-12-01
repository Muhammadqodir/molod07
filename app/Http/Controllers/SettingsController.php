<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Account settings shared by all roles: change login (e-mail) and password.
 */
class SettingsController extends Controller
{
    public function show()
    {
        return view('settings');
    }

    public function updateEmail(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'email' => [
                'required', 'string', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'current_password' => ['required', 'current_password'],
        ], [
            'email.required' => 'Укажите новый e-mail.',
            'email.email' => 'Укажите корректный e-mail.',
            'email.max' => 'E-mail не должен быть длиннее 255 символов.',
            'email.unique' => 'Этот e-mail уже используется другим аккаунтом.',
            'current_password.required' => 'Введите текущий пароль, чтобы сменить e-mail.',
            'current_password.current_password' => 'Неверный текущий пароль.',
        ]);

        $email = mb_strtolower(trim($validated['email']));

        if ($email === mb_strtolower($user->email)) {
            return back()->with('success', 'Этот e-mail уже указан в вашем аккаунте.');
        }

        $user->email = $email;
        $user->save();

        return back()->with('success', 'Логин (e-mail) успешно изменён. Используйте его при следующем входе.');
    }

    public function updatePassword(Request $request)
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required' => 'Введите текущий пароль.',
            'current_password.current_password' => 'Неверный текущий пароль.',
            'password.required' => 'Введите новый пароль.',
            'password.min' => 'Новый пароль должен содержать не менее 8 символов.',
            'password.confirmed' => 'Новый пароль и подтверждение не совпадают.',
            'password.different' => 'Новый пароль должен отличаться от текущего.',
        ]);

        $user = $request->user();
        $user->password = Hash::make($request->input('password'));
        $user->save();

        return back()->with('success', 'Пароль успешно изменён.');
    }
}
