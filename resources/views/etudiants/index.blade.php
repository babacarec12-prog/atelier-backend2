@extends('layouts.app')
@section('titre', 'Gestion des Étudiants')
@section('contenu')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold tracking-tight">Étudiants</h1>
        <p class="text-[#4c669a] mt-1">{{ $etudiants->total() }} étudiant(s) inscrit(s).</p>
    </div>
    <a href="{{ route('etudiants.create') }}" class="flex items-center gap-2 h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold hover:bg-blue-700">
        <span class="material-symbols-outlined text-[20px]">person_add</span> Ajouter un étudiant
    </a>
</div>

<form method="GET" class="bg-white rounded-xl border border-[#e7ebf3] p-4 flex flex-wrap gap-3 items-end">
    <label class="flex flex-col gap-1 flex-1 min-w-56">
        <span class="text-xs font-medium text-[#4c669a]">Recherche</span>
        <input name="recherche" value="{{ request('recherche') }}" placeholder="Matricule, nom ou prénom" class="champ"/>
    </label>
    <label class="flex flex-col gap-1 min-w-56">
        <span class="text-xs font-medium text-[#4c669a]">Niveau</span>
        <select name="niveau_id" class="champ">
            <option value="">Tous les niveaux</option>
            @foreach($niveaux as $n)
                <option value="{{ $n->id }}" @selected(request('niveau_id') == $n->id)>{{ $n->libelle }}</option>
            @endforeach
        </select>
    </label>
    <button class="h-11 px-5 rounded-lg bg-primary text-white text-sm font-bold">Filtrer</button>
    @if(request()->hasAny(['recherche', 'niveau_id']))
        <a href="{{ route('etudiants.index') }}" class="h-11 px-4 flex items-center text-sm text-[#4c669a]">Effacer</a>
    @endif
</form>

<div class="bg-white rounded-xl border border-[#e7ebf3] overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr>
                <th class="px-5 py-3">Matricule</th><th class="px-5 py-3">Étudiant</th><th class="px-5 py-3">Groupe</th>
                <th class="px-5 py-3">Niveau</th><th class="px-5 py-3">Année</th><th class="px-5 py-3 text-right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($etudiants as $e)
                <tr class="border-t border-[#e7ebf3] hover:bg-[#f8f9fc]">
                    <td class="px-5 py-3 font-mono">{{ $e->matricule }}</td>
                    <td class="px-5 py-3">
                        <div class="flex items-center gap-3">
                            <div class="size-9 rounded-full bg-primary/10 text-primary font-bold text-xs flex items-center justify-center">{{ mb_strtoupper(mb_substr($e->prenom, 0, 1).mb_substr($e->nom, 0, 1)) }}</div>
                            <div><p class="font-medium">{{ $e->nom_complet }}</p><p class="text-xs text-[#4c669a]">{{ $e->email }}</p></div>
                        </div>
                    </td>
                    <td class="px-5 py-3">{{ $e->groupe ?? '—' }}</td>
                    <td class="px-5 py-3">{{ $e->niveau?->libelle }}</td>
                    <td class="px-5 py-3">{{ $e->annee?->libelle }}</td>
                    <td class="px-5 py-3">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('etudiants.edit', $e) }}" title="Modifier" class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-primary">
                                <span class="material-symbols-outlined text-[20px]">edit</span>
                            </a>
                            <form method="POST" action="{{ route('etudiants.destroy', $e) }}" onsubmit="return confirm('Supprimer {{ addslashes($e->nom_complet) }} et toutes ses notes ?')">
                                @csrf @method('DELETE')
                                <button title="Supprimer" class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-red-600">
                                    <span class="material-symbols-outlined text-[20px]">delete</span>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-[#4c669a]">Aucun étudiant trouvé.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div>{{ $etudiants->links() }}</div>
@endsection
