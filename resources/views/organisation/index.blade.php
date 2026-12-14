@extends('layouts.app')
@section('titre', 'Filières & Modules')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Configuration Académique</h1>
    <p class="text-[#4c669a] mt-1">Département → Filière → Niveau → Semestre → Module.</p>
</div>

{{-- Modules --}}
<div class="bg-white rounded-xl border border-[#e7ebf3]">
    <div class="flex flex-wrap items-center justify-between gap-3 px-6 py-4 border-b border-[#e7ebf3]">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">view_module</span> Modules ({{ $modules->total() }})</h3>
        <form method="GET" class="flex gap-2">
            <input name="recherche" value="{{ request('recherche') }}" placeholder="Code ou intitulé" class="champ !h-9"/>
            <button class="h-9 px-4 rounded-lg bg-primary text-white text-sm">Chercher</button>
        </form>
    </div>
    <div class="overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr><th class="px-5 py-3">Code</th><th class="px-5 py-3">Module</th><th class="px-5 py-3">Responsable</th><th class="px-5 py-3">Semestre</th>
                <th class="px-5 py-3">Coef / Crédits</th><th class="px-5 py-3">Statut</th><th class="px-5 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody>
        @forelse($modules as $m)
            <tr class="border-t border-[#e7ebf3]">
                <td class="px-5 py-3 font-mono font-medium">{{ $m->code }}</td>
                <td class="px-5 py-3"><p class="font-medium">{{ $m->intitule }}</p><p class="text-xs text-[#4c669a]">{{ $m->filiere?->nom }}</p></td>
                <td class="px-5 py-3">{{ $m->responsable?->nom_complet ?? 'Non assigné' }}</td>
                <td class="px-5 py-3">{{ $m->semestre?->code }} <span class="text-xs text-[#4c669a]">{{ $m->semestre?->niveau?->code }}</span></td>
                <td class="px-5 py-3">{{ $m->coefficient }} / {{ $m->credits }}</td>
                <td class="px-5 py-3">
                    <span class="px-2 py-1 rounded-full text-xs font-medium {{ ['actif' => 'bg-green-100 text-green-700', 'en_attente' => 'bg-amber-100 text-amber-700', 'archive' => 'bg-gray-100 text-gray-600'][$m->statut] ?? '' }}">{{ \App\Models\Module::STATUTS[$m->statut] ?? $m->statut }}</span>
                    @if($m->cloture)<span class="px-2 py-1 rounded-full text-xs bg-blue-100 text-blue-700">Clôturé</span>@endif
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('organisation.modules.edit', $m) }}" class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-primary"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                        <form method="POST" action="{{ route('organisation.modules.destroy', $m) }}" onsubmit="return confirm('Supprimer le module {{ $m->code }} et ses notes ?')">
                            @csrf @method('DELETE')
                            <button class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-red-600"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-[#4c669a]">Aucun module.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
    {{-- Pagination (ajoutée côté Blade pour coller au paginate() du contrôleur) --}}
    <div class="px-6 py-4 border-t border-[#e7ebf3]">{{ $modules->links() }}</div>
</div>

<details class="bg-white rounded-xl border border-[#e7ebf3]" @if($errors->any()) open @endif>
    <summary class="px-6 py-4 font-bold cursor-pointer flex items-center gap-2"><span class="material-symbols-outlined text-primary">add_circle</span> Nouveau module</summary>
    <form method="POST" action="{{ route('organisation.modules.store') }}" class="px-6 pb-6 flex flex-col gap-4">
        @csrf
        @include('organisation._champs_module')
        <div><button class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold">Créer le module</button></div>
    </form>
</details>

{{-- Structure : départements, filières, niveaux, semestres --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    @php
        $blocs = [
            ['departement', 'Départements', 'apartment', $departements, fn ($d) => $d->code.' — '.$d->nom, fn ($d) => $d->filieres_count.' filière(s)'],
            ['filiere', 'Filières', 'schema', $filieres, fn ($f) => $f->code.' — '.$f->nom, fn ($f) => $f->departement?->nom.($f->responsable ? ' · Resp. '.$f->responsable->nom_complet : '')],
            ['niveau', 'Niveaux', 'stairs', $niveaux, fn ($n) => $n->libelle, fn ($n) => $n->etudiants_count.' étudiant(s)'],
            ['semestre', 'Semestres', 'calendar_month', $semestres, fn ($s) => $s->code.' — '.$s->libelle, fn ($s) => $s->niveau?->libelle],
        ];
    @endphp
    @foreach($blocs as [$type, $titre, $icone, $liste, $libelle, $detail])
        <div class="bg-white rounded-xl border border-[#e7ebf3]">
            <div class="px-6 py-4 border-b border-[#e7ebf3] font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">{{ $icone }}</span>{{ $titre }}</div>
            <ul class="divide-y divide-[#e7ebf3]">
                @forelse($liste as $el)
                    <li class="px-6 py-2.5 flex items-center justify-between gap-3">
                        <div><p class="text-sm font-medium">{{ $libelle($el) }}</p><p class="text-xs text-[#4c669a]">{{ $detail($el) }}</p></div>
                        <form method="POST" action="{{ route('organisation.destroy', [$type, $el->id]) }}" onsubmit="return confirm('Supprimer cet élément et tout ce qui y est rattaché ?')">
                            @csrf @method('DELETE')
                            <button class="text-[#4c669a] hover:text-red-600"><span class="material-symbols-outlined text-[20px]">delete</span></button>
                        </form>
                    </li>
                @empty
                    <li class="px-6 py-4 text-sm text-[#4c669a]">Aucun élément.</li>
                @endforelse
            </ul>
            <form method="POST" action="{{ route('organisation.'.($type === 'filiere' ? 'filieres' : ($type === 'niveau' ? 'niveaux' : $type.'s')).'.store') }}" class="px-6 py-4 border-t border-[#e7ebf3] bg-[#f8f9fc] rounded-b-xl flex flex-wrap gap-2 items-end">
                @csrf
                @if($type === 'departement')
                    <input name="code" value="{{ old('code') }}" placeholder="Code" required class="champ w-24"/>
                    <input name="nom" value="{{ old('nom') }}" placeholder="Nom du département" required class="champ flex-1"/>
                @elseif($type === 'filiere')
                    <select name="departement_id" required class="champ"><option value="">Département</option>@foreach($departements as $d)<option value="{{ $d->id }}" @selected(old('departement_id') == $d->id)>{{ $d->nom }}</option>@endforeach</select>
                    <input name="code" value="{{ old('code') }}" placeholder="Code" required class="champ w-20"/>
                    <input name="nom" value="{{ old('nom') }}" placeholder="Nom" required class="champ flex-1"/>
                    <select name="responsable_id" class="champ"><option value="">Chef de filière</option>@foreach($enseignants as $u)<option value="{{ $u->id }}" @selected(old('responsable_id') == $u->id)>{{ $u->nom_complet }}</option>@endforeach</select>
                @elseif($type === 'niveau')
                    <select name="filiere_id" required class="champ"><option value="">Filière</option>@foreach($filieres as $f)<option value="{{ $f->id }}" @selected(old('filiere_id') == $f->id)>{{ $f->nom }}</option>@endforeach</select>
                    <input name="code" value="{{ old('code') }}" placeholder="L1, M1…" required class="champ w-20"/>
                    <input name="libelle" value="{{ old('libelle') }}" placeholder="Licence 1 - …" required class="champ flex-1"/>
                @else
                    <select name="niveau_id" required class="champ"><option value="">Niveau</option>@foreach($niveaux as $n)<option value="{{ $n->id }}" @selected(old('niveau_id') == $n->id)>{{ $n->libelle }}</option>@endforeach</select>
                    <input name="code" value="{{ old('code') }}" placeholder="S1…" required class="champ w-20"/>
                    <input name="libelle" value="{{ old('libelle') }}" placeholder="Semestre 1" required class="champ flex-1"/>
                @endif
                <button class="h-11 px-4 rounded-lg bg-primary text-white text-sm font-bold">Ajouter</button>
            </form>
        </div>
    @endforeach
</div>
@endsection
