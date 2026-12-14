<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Profil de l'utilisateur connecté (infos + mot de passe).
 * Accès : tout utilisateur authentifié.
 */
class ParametresController extends Controller
{
    /**
     * Affiche le formulaire de profil.
     * La vue reçoit : $departements (select) ; l'utilisateur vient de auth()->user().
     */
    public function edit()
    {
        return view('parametres.index', [
            'departements' => Departement::orderBy('nom')->get(),
        ]);
    }

    /**
     * Met à jour les informations du profil (pas le rôle — réservé à l'admin).
     * Reçoit : prénom, nom, email, téléphone?, département?.
     */
    public function update(Request $request)
    {
        $utilisateur = $request->user();

        $donnees = $request->validate([
            'prenom'         => 'required|string|max:100',
            'nom'            => 'required|string|max:100',
            'email'          => ['required', 'email', Rule::unique('users')->ignore($utilisateur)],
            'telephone'      => 'nullable|string|max:30',
            'departement_id' => 'nullable|exists:departements,id',
        ]);

        $avant = $utilisateur->only(array_keys($donnees));
        $utilisateur->update($donnees);
        Audit::log('modification_profil', $utilisateur, $avant, $donnees);

        return back()->with('success', 'Votre profil a été mis à jour.');
    }

    /**
     * Change le mot de passe après vérification de l'ancien.
     * Reçoit : actuel, password, password_confirmation.
     */
    public function motDePasse(Request $request)
    {
        $request->validate([
            'actuel'   => 'required',
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        if (! Hash::check($request->actuel, $request->user()->password)) {
            return back()->withErrors(['actuel' => 'Le mot de passe actuel est incorrect.']);
        }

        $request->user()->update(['password' => $request->password]);
        Audit::log('changement_mot_de_passe', $request->user());

        return back()->with('success', 'Votre mot de passe a été changé.');
    }
}
