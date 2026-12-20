<?php

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\SignInWithGoogleAction;
use App\Http\Controllers\Controller;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GoogleAuthController extends Controller
{
    public function redirect(): SymfonyRedirectResponse
    {
        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request, SignInWithGoogleAction $signInWithGoogle): RedirectResponse
    {
        if ($request->filled('error')) {
            return $this->backToLogin('Cancelaste el inicio de sesión con Google.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException|GuzzleException $exception) {
            report($exception);

            return $this->backToLogin('No pudimos conectar con Google. Inténtalo de nuevo.');
        }

        $user = $signInWithGoogle->execute($googleUser);

        if ($user === null) {
            return $this->backToLogin('Tu correo de Google no está verificado. Verifícalo en Google o entra con tu correo y contraseña.');
        }

        // Same hand-off Fortify uses, so Google never skips a second factor the person turned on.
        if ($user->hasEnabledTwoFactorAuthentication()) {
            $request->session()->put(['login.id' => $user->getKey(), 'login.remember' => true]);

            return redirect()->route('two-factor.login');
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return redirect()->intended(config('fortify.home'));
    }

    protected function backToLogin(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => $message]);
    }
}
