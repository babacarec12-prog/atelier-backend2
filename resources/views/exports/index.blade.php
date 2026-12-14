@extends('layouts.app')
@section('titre', 'Bulletins & Exports')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Exportation des Données</h1>
    <p class="text-[#4c669a] mt-1">Générez et imprimez les bulletins, les PV de délibération et les fichiers Excel. Seules les notes <b>validées</b> ou <b>verrouillées</b> sont prises en compte.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <form method="GET" action="{{ route('exports.bulletins') }}" target="_blank" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">description</span> Bulletin d'un étudiant</h3>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Étudiant</span>
            <select name="etudiant_id" required class="champ">@foreach($etudiants as $e)<option value="{{ $e->id }}">{{ $e->nom_complet }} ({{ $e->matricule }})</option>@endforeach</select></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Semestre</span>
            <select name="semestre_id" required class="champ">@foreach($semestres as $s)<option value="{{ $s->id }}">{{ $s->code }} — {{ $s->niveau->libelle }}</option>@endforeach</select></label>
        <button class="h-11 rounded-lg bg-primary text-white font-bold flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span> Générer le bulletin</button>
    </form>

    <form method="GET" action="{{ route('exports.bulletins') }}" target="_blank" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">library_books</span> Bulletins de toute une classe</h3>
        <p class="text-sm text-[#4c669a]">Un bulletin par page, prêt à imprimer.</p>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Semestre</span>
            <select name="semestre_id" required class="champ">@foreach($semestres as $s)<option value="{{ $s->id }}">{{ $s->code }} — {{ $s->niveau->libelle }}</option>@endforeach</select></label>
        <button class="h-11 rounded-lg bg-primary text-white font-bold flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span> Générer les bulletins</button>
    </form>

    <form method="GET" action="{{ route('exports.pv') }}" target="_blank" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">gavel</span> PV de délibération</h3>
        <p class="text-sm text-[#4c669a]">Tableau des résultats, classement, décisions du jury et taux de réussite.</p>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Semestre</span>
            <select name="semestre_id" required class="champ">@foreach($semestres as $s)<option value="{{ $s->id }}">{{ $s->code }} — {{ $s->niveau->libelle }}</option>@endforeach</select></label>
        <button class="h-11 rounded-lg bg-primary text-white font-bold flex items-center justify-center gap-2"><span class="material-symbols-outlined">print</span> Générer le PV</button>
    </form>

    <form method="GET" action="{{ route('exports.csv') }}" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-green-600">table_view</span> Fichier Excel (CSV)</h3>
        <p class="text-sm text-[#4c669a]">Toutes les moyennes d'un semestre, à ouvrir avec Excel.</p>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Semestre</span>
            <select name="semestre_id" required class="champ">@foreach($semestres as $s)<option value="{{ $s->id }}">{{ $s->code }} — {{ $s->niveau->libelle }}</option>@endforeach</select></label>
        <button class="h-11 rounded-lg bg-green-600 text-white font-bold flex items-center justify-center gap-2"><span class="material-symbols-outlined">download</span> Télécharger</button>
    </form>
</div>

<div class="bg-white rounded-xl border border-[#e7ebf3] overflow-x-auto">
    <div class="px-6 py-4 border-b border-[#e7ebf3] font-bold">Historique des exports</div>
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left"><tr><th class="px-5 py-3">Date</th><th class="px-5 py-3">Type</th><th class="px-5 py-3">Format</th><th class="px-5 py-3">Par</th></tr></thead>
        <tbody>
        @forelse($historique as $h)
            <tr class="border-t border-[#e7ebf3]"><td class="px-5 py-3">{{ \Carbon\Carbon::parse($h->created_at)->format('d/m/Y H:i') }}</td><td class="px-5 py-3">{{ ['bulletin' => 'Bulletin', 'pv_deliberation' => 'PV de délibération', 'donnees_brutes' => 'Excel (CSV)'][$h->type] ?? $h->type }}</td><td class="px-5 py-3 uppercase">{{ $h->format }}</td><td class="px-5 py-3">{{ $h->prenom }} {{ $h->nom }}</td></tr>
        @empty
            <tr><td colspan="4" class="px-5 py-6 text-center text-[#4c669a]">Aucun export.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
