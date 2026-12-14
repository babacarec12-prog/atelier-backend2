<?php

namespace App\Http\Controllers;

use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Affiche le formulaire de connexion (vue auth.login).
     */
    public function formulaire()
    {
        return view('auth.login');
    }

    /**
     * Tente la connexion. Protégé aussi par throttle:5,1 sur la route.
     * Reçoit : email, password, remember?
     */
    public function connexion(Request $request)
    {
        $identifiants = $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        if (! Auth::attempt($identifiants + ['actif' => true], $request->boolean('remember'))) {
            return back()->withErrors(['email' => 'Email ou mot de passe incorrect.'])->onlyInput('email');
        }

        $request->session()->regenerate();
        $request->user()->forceFill(['derniere_connexion' => now()])->save();
        Audit::log('connexion', $request->user());

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Déconnecte l'utilisateur et invalide la session.
     * Protégé par le middleware auth (voir routes/web.php).
     */
    public function deconnexion(Request $request)
    {
        if ($request->user()) {
            Audit::log('deconnexion', $request->user());
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
