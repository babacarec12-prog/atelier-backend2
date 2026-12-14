@extends('layouts.app')
@section('titre', 'Validation des Notes')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Consultation et Validation</h1>
    <p class="text-[#4c669a] mt-1">Workflow : Brouillon → Soumis → Validé → Verrouillé. Vérifiez les scans avant validation.</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach([['pending_actions', 'En attente', $compteurs['soumis'], 'text-amber-600 bg-amber-50'], ['check_circle', 'Validées aujourd\'hui', $compteurs['valide'], 'text-green-600 bg-green-50'], ['block', 'Rejetées', $compteurs['rejete'], 'text-red-600 bg-red-50'], ['functions', 'Total des notes', $compteurs['total'], 'text-primary bg-blue-50']] as [$i, $l, $v, $c])
        <div class="bg-white rounded-xl border border-[#e7ebf3] p-5 flex items-center gap-4">
            <div class="size-11 rounded-lg flex items-center justify-center {{ $c }}"><span class="material-symbols-outlined">{{ $i }}</span></div>
            <div><p class="text-sm text-[#4c669a]">{{ $l }}</p><p class="text-2xl font-bold">{{ $v }}</p></div>
        </div>
    @endforeach
</div>

<form method="GET" class="bg-white rounded-xl border border-[#e7ebf3] p-4 flex flex-wrap gap-3 items-end">
    <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Filière</span>
        <select name="filiere_id" class="champ"><option value="">Toutes</option>@foreach($filieres as $f)<option value="{{ $f->id }}" @selected(request('filiere_id') == $f->id)>{{ $f->nom }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Module</span>
        <select name="module_id" class="champ"><option value="">Tous</option>@foreach($modules as $m)<option value="{{ $m->id }}" @selected(request('module_id') == $m->id)>{{ $m->code }} — {{ $m->intitule }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Statut</span>
        <select name="statut" class="champ"><option value="tous" @selected($statut === 'tous')>Tous les statuts</option>@foreach(\App\Models\Note::STATUTS as $k => $v)<option value="{{ $k }}" @selected($statut === $k)>{{ $v }}</option>@endforeach</select></label>
    <label class="flex flex-col gap-1 flex-1 min-w-48"><span class="text-xs font-medium text-[#4c669a]">Recherche</span>
        <input name="recherche" value="{{ request('recherche') }}" placeholder="Étudiant ou matricule" class="champ"/></label>
    <button class="h-11 px-5 rounded-lg bg-primary text-white text-sm font-bold">Filtrer</button>
</form>

<form method="POST" action="{{ route('validation.traiter') }}" class="bg-white rounded-xl border border-[#e7ebf3]">
    @csrf
    <div class="flex flex-wrap items-center gap-3 px-6 py-4 border-b border-[#e7ebf3]">
        <span class="text-sm font-bold">Action sur la sélection :</span>
        <button name="action" value="valider" class="h-9 px-4 rounded-lg bg-green-600 text-white text-sm font-bold flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">done_all</span>Valider</button>
        <input name="motif" placeholder="Motif du rejet" class="champ !h-9 w-56"/>
        <button name="action" value="rejeter" class="h-9 px-4 rounded-lg bg-red-600 text-white text-sm font-bold flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">block</span>Rejeter</button>
        <button name="action" value="verrouiller" class="h-9 px-4 rounded-lg bg-primary text-white text-sm font-bold flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">lock</span>Verrouiller</button>
        @if(auth()->user()->role === 'administrateur')
            <button name="action" value="deverrouiller" class="h-9 px-4 rounded-lg border border-[#cfd7e7] text-sm flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">lock_open</span>Déverrouiller</button>
        @endif
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr><th class="px-4 py-3"><input type="checkbox" onclick="document.querySelectorAll('.choix').forEach(c => c.checked = this.checked)" class="rounded border-[#cfd7e7]"/></th>
                <th class="px-4 py-3">Étudiant</th><th class="px-4 py-3">Module</th><th class="px-3 py-3 text-center">Devoir</th><th class="px-3 py-3 text-center">TP</th><th class="px-3 py-3 text-center">CC</th><th class="px-3 py-3 text-center">Examen</th><th class="px-3 py-3 text-center">Moyenne</th><th class="px-4 py-3">Statut</th><th class="px-4 py-3">Scan</th></tr>
        </thead>
        <tbody>
        @forelse($notes as $n)
            <tr class="border-t border-[#e7ebf3]">
                <td class="px-4 py-3"><input type="checkbox" name="ids[]" value="{{ $n->id }}" class="choix rounded border-[#cfd7e7]"/></td>
                <td class="px-4 py-3"><p class="font-medium">{{ $n->etudiant?->nom_complet }}</p><p class="text-xs text-[#4c669a]">{{ $n->etudiant?->matricule }} · {{ ucfirst($n->session) }}</p></td>
                <td class="px-4 py-3">{{ $n->module?->code }}</td>
                @foreach(['note_devoir', 'note_tp', 'note_cc', 'note_examen'] as $c)
                    <td class="px-3 py-3 text-center">{{ $n->$c !== null ? number_format($n->$c, 2, ',', '') : '—' }}</td>
                @endforeach
                <td class="px-3 py-3 text-center font-bold {{ $n->moyenne < 10 ? 'text-red-600' : '' }}">{{ $n->moyenne !== null ? number_format($n->moyenne, 2, ',', '') : '—' }}</td>
                <td class="px-4 py-3"><span class="px-2 py-1 rounded-full text-xs {{ \App\Models\Note::COULEURS[$n->statut] }}">{{ \App\Models\Note::STATUTS[$n->statut] }}</span>
                    @if($n->motif_rejet && $n->statut === 'rejete')<p class="text-xs text-red-600 mt-1">{{ $n->motif_rejet }}</p>@endif</td>
                <td class="px-4 py-3">@if($n->feuille_note_id)<a href="{{ route('importation.fichier', $n->feuille_note_id) }}" target="_blank" class="text-primary"><span class="material-symbols-outlined">description</span></a>@else<span class="text-[#4c669a]">—</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="10" class="px-5 py-8 text-center text-[#4c669a]">Aucune note pour ces critères.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</form>
<div>{{ $notes->links() }}</div>
@endsection
