<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token)
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email', ''),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        // PasswordRule::defaults() : meme regle que UpdateProfileRequest
        // (source unique pour la politique de mot de passe - voir aussi
        // AppServiceProvider si elle doit un jour etre renforcee) plutot
        // qu'un "min:8" ad hoc repete ici.
        $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::defaults()],
        ]);

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function (User $user, string $password) {
                $user->forceFill(['password' => Hash::make($password)])->setRememberToken(Str::random(60));
                $user->save();
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => [__($status)]]);
        }

        // Cette route n'est plus accessible que via le prefixe admin
        // "secret" (voir routes/web.php) : on renvoie donc vers la connexion
        // classique (identifiant/mot de passe) de cette meme zone, pas vers
        // la page publique /connexion (SSO uniquement).
        return redirect()->route('admin.login')->with('status', __($status));
    }
}
