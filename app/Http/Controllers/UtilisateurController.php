<?php

namespace App\Http\Controllers;

use App\Models\Departement;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

/**
 * Gestion des comptes utilisateurs (création + activation/désactivation).
 * Accès : administrateur uniquement.
 */
class UtilisateurController extends Controller
{
    /**
     * Liste des comptes + formulaire de création.
     * La vue reçoit : $utilisateurs, $departements.
     */
    public function index()
    {
        return view('utilisateurs.index', [
            'utilisateurs' => User::with('departement')->orderBy('nom')->orderBy('prenom')->get(),
            'departements' => Departement::orderBy('nom')->get(),
        ]);
    }

    /**
     * Crée un nouveau compte.
     * Reçoit : prénom, nom, email, téléphone?, rôle, département?, mot de passe.
     */
    public function store(Request $request)
    {
        $donnees = $request->validate([
            'prenom'         => 'required|string|max:100',
            'nom'            => 'required|string|max:100',
            'email'          => 'required|email|unique:users,email',
            'telephone'      => 'nullable|string|max:30',
            'role'           => 'required|in:'.implode(',', array_keys(User::ROLES)),
            'departement_id' => 'nullable|exists:departements,id',
            'password'       => ['required', Password::min(8)],
        ]);

        $utilisateur = User::create($donnees);
        Audit::log('creation', $utilisateur, null, $utilisateur->only(['prenom', 'nom', 'email', 'role']));

        return back()->with('success', "Le compte de {$utilisateur->nom_complet} a été créé.");
    }

    /**
     * Active ou désactive un compte (sans le supprimer).
     * Impossible de se désactiver soi-même.
     */
    public function basculer(User $utilisateur)
    {
        if ($utilisateur->id === auth()->id()) {
            return back()->with('erreur', 'Vous ne pouvez pas désactiver votre propre compte.');
        }

        $utilisateur->update(['actif' => ! $utilisateur->actif]);
        Audit::log(
            $utilisateur->actif ? 'activation_compte' : 'desactivation_compte',
            $utilisateur
        );

        return back()->with(
            'success',
            "Le compte de {$utilisateur->nom_complet} a été ".($utilisateur->actif ? 'activé.' : 'désactivé.')
        );
    }
}
