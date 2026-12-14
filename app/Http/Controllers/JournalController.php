<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Journal d'audit : qui a fait quoi, quand et pourquoi.
 * Accès : administrateur uniquement.
 */
class JournalController extends Controller
{
    /**
     * Liste paginée des entrées du journal, avec filtres optionnels.
     * La vue reçoit : $entrees, $actions_disponibles.
     * Filtres GET : action (exacte), utilisateur (nom / prénom / email).
     */
    public function index(Request $request)
    {
        $request->validate([
            'action'      => 'nullable|string|max:100',
            'utilisateur' => 'nullable|string|max:100',
        ]);

        $entrees = DB::table('journal_audit')
            ->leftJoin('users', 'users.id', '=', 'journal_audit.user_id')
            ->select('journal_audit.*', 'users.prenom', 'users.nom', 'users.email')
            ->when($request->filled('action'), fn ($q) => $q->where('journal_audit.action', $request->action))
            ->when($request->filled('utilisateur'), function ($q) use ($request) {
                $recherche = '%'.$request->utilisateur.'%';
                $q->where(function ($q) use ($recherche) {
                    $q->where('users.prenom', 'like', $recherche)
                        ->orWhere('users.nom', 'like', $recherche)
                        ->orWhere('users.email', 'like', $recherche);
                });
            })
            ->orderByDesc('journal_audit.id')
            ->paginate(25)
            ->withQueryString();

        // Liste des actions déjà présentes (pour le select du filtre)
        $actions_disponibles = DB::table('journal_audit')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('journal.index', compact('entrees', 'actions_disponibles'));
    }
}
