@extends('layouts.app')
@section('titre', 'Saisie des Notes')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Saisie des notes</h1>
    <p class="text-[#4c669a] mt-1">Moyenne = 40 % contrôle continu (moyenne devoir, TP, CC) + 60 % examen. Calculée automatiquement.</p>
</div>

<form method="GET" class="bg-white rounded-xl border border-[#e7ebf3] p-4 flex flex-wrap gap-3 items-end">
    <label class="flex flex-col gap-1 flex-1 min-w-64"><span class="text-xs font-medium text-[#4c669a]">Module</span>
        <select name="module_id" class="champ" onchange="this.form.submit()">
            <option value="">Choisir un module</option>
            @foreach($modules as $m)
                <option value="{{ $m->id }}" @selected($module?->id == $m->id)>{{ $m->code }} — {{ $m->intitule }} ({{ $m->semestre?->niveau?->code }} {{ $m->semestre?->code }})</option>
            @endforeach
        </select></label>
    <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Session</span>
        <select name="session" class="champ" onchange="this.form.submit()">
            <option value="normale" @selected($session === 'normale')>Normale</option>
            <option value="rattrapage" @selected($session === 'rattrapage')>Rattrapage</option>
        </select></label>
    <button class="h-11 px-5 rounded-lg bg-primary text-white text-sm font-bold">Afficher</button>
</form>

@if($module)
<form method="POST" action="{{ route('notes.store') }}" class="bg-white rounded-xl border border-[#e7ebf3]">
    @csrf
    <input type="hidden" name="module_id" value="{{ $module->id }}"/>
    <input type="hidden" name="session" value="{{ $session }}"/>
    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-[#e7ebf3]">
        <div>
            <h3 class="font-bold">{{ $module->code }} — {{ $module->intitule }}</h3>
            <p class="text-xs text-[#4c669a]">{{ $module->semestre->niveau->libelle }} · {{ $module->semestre->libelle }} · coef. {{ $module->coefficient }} · {{ $lignes->count() }} étudiant(s)</p>
        </div>
        <label class="flex items-center gap-2 text-sm">Feuille scannée :
            <select name="feuille_note_id" class="champ !h-9">
                <option value="">Aucune</option>
                @foreach($feuilles as $f)
                    <option value="{{ $f->id }}" @selected(request('feuille') == $f->id)>{{ $f->nom_fichier }}</option>
                @endforeach
            </select>
            @if($feuilles->isNotEmpty())
                <a href="{{ route('importation.fichier', request('feuille') ?: $feuilles->first()) }}" target="_blank" class="text-primary text-sm flex items-center gap-1"><span class="material-symbols-outlined text-[18px]">visibility</span>Voir</a>
            @endif
        </label>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr><th class="px-4 py-3">Étudiant</th><th class="px-4 py-3">Matricule</th><th class="px-2 py-3 text-center">Devoir</th><th class="px-2 py-3 text-center">TP</th><th class="px-2 py-3 text-center">CC</th><th class="px-2 py-3 text-center">Examen</th><th class="px-4 py-3 text-center">Moyenne</th><th class="px-4 py-3">Statut</th></tr>
        </thead>
        <tbody>
        @forelse($lignes as ['etudiant' => $e, 'note' => $n])
            @php $bloque = $n && ! $n->modifiable(); @endphp
            <tr class="border-t border-[#e7ebf3] {{ $bloque ? 'bg-[#f8f9fc]' : '' }}">
                <td class="px-4 py-2 font-medium">{{ $e->nom_complet }}</td>
                <td class="px-4 py-2 font-mono text-[#4c669a]">{{ $e->matricule }}</td>
                @foreach(['devoir', 'tp', 'cc', 'examen'] as $champ)
                    <td class="px-2 py-2 text-center">
                        <input type="number" step="0.25" min="0" max="20" name="notes[{{ $e->id }}][{{ $champ }}]"
                               value="{{ old("notes.{$e->id}.{$champ}", $n?->{'note_'.$champ}) }}" @disabled($bloque)
                               class="w-20 h-9 text-center rounded-lg border-[#cfd7e7] text-sm disabled:bg-gray-100"/>
                    </td>
                @endforeach
                <td class="px-4 py-2 text-center font-bold {{ $n?->moyenne !== null && $n->moyenne < 10 ? 'text-red-600' : '' }}">{{ $n?->moyenne !== null ? number_format($n->moyenne, 2, ',', ' ') : '—' }}</td>
                <td class="px-4 py-2">
                    @if($n)
                        <span class="px-2 py-1 rounded-full text-xs {{ \App\Models\Note::COULEURS[$n->statut] }}">{{ \App\Models\Note::STATUTS[$n->statut] }}</span>
                        @if($n->statut === 'rejete' && $n->motif_rejet)<p class="text-xs text-red-600 mt-1">{{ $n->motif_rejet }}</p>@endif
                    @else
                        <span class="text-xs text-[#4c669a]">Non saisie</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-5 py-8 text-center text-[#4c669a]">Aucun étudiant inscrit dans le niveau de ce module.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    <div class="flex flex-wrap justify-end gap-3 px-6 py-4 border-t border-[#e7ebf3] bg-[#f8f9fc] rounded-b-xl">
        <button name="action" value="brouillon" class="h-10 px-5 rounded-lg border border-[#cfd7e7] bg-white text-sm font-medium flex items-center gap-2"><span class="material-symbols-outlined text-[20px]">save</span> Enregistrer en brouillon</button>
        <button name="action" value="soumettre" onclick="return confirm('Soumettre ces notes à validation ? Elles ne pourront plus être modifiées.')" class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold flex items-center gap-2"><span class="material-symbols-outlined text-[20px]">send</span> Soumettre à validation</button>
    </div>
</form>
@endif
@endsection
