<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class SessionController extends Controller
{
    public function store(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->validated();
        $key = 'login:'.$credentials['username'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $seconds = RateLimiter::availableIn($key);

            throw ValidationException::withMessages([
                'username' => "Demasiados intentos. Vuelve a intentarlo en {$seconds} s.",
            ]);
        }

        if (! Auth::attempt($credentials + ['is_active' => true])) {
            RateLimiter::hit($key);

            throw ValidationException::withMessages([
                'username' => 'El usuario o la contraseña no son correctos, o la cuenta no está disponible.',
            ]);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return to_route('home');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login');
    }
}
