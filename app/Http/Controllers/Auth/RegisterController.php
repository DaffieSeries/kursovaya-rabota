<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'name.required' => 'Укажите имя.',
            'name.max' => 'Имя должно содержать не больше 50 символов.',
            'email.required' => 'Укажите e-mail.',
            'email.email' => 'Введите корректный e-mail.',
            'email.max' => 'E-mail слишком длинный.',
            'password.required' => 'Укажите пароль.',
            'password.min' => 'Пароль должен содержать не меньше 8 символов.',
            'password.confirmed' => 'Пароли не совпадают.',
        ]);

        if (strlen($data['password']) > 72) {
            throw ValidationException::withMessages(['password' => 'Пароль слишком длинный. Используйте не более 72 байт.']);
        }

        $user = User::firstOrCreate(
            ['email' => Str::lower($data['email'])],
            ['name' => $data['name'], 'password' => $data['password']],
        );

        if (! $user->wasRecentlyCreated) {
            throw ValidationException::withMessages(['email' => 'Этот e-mail уже зарегистрирован. Войдите в свой аккаунт.']);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('favorites.index'));
    }
}
