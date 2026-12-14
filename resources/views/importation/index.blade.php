@extends('layouts.app')
@section('titre', 'Importation et Numérisation')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Nouvelle Importation</h1>
    <p class="text-[#4c669a] mt-1">Déposez les feuilles de notes scannées, puis saisissez les notes à partir du scan.</p>
</div>

<form method="POST" action="{{ route('importation.store') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    @csrf
    <div class="lg:col-span-2 bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">cloud_upload</span> Documents source</h3>
        <label class="flex flex-col items-center justify-center gap-2 border-2 border-dashed border-[#cfd7e7] rounded-xl p-10 bg-[#f8f9fc] cursor-pointer hover:border-primary">
            <span class="material-symbols-outlined text-5xl text-primary">upload_file</span>
            <span class="font-bold">Cliquez pour choisir les fichiers</span>
            <span class="text-xs text-[#4c669a]">PDF, JPG, PNG — 25 Mo max par fichier</span>
            <input type="file" name="fichiers[]" multiple accept=".pdf,.jpg,.jpeg,.png" required class="text-sm mt-2"/>
        </label>
    </div>
    <div class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">tune</span> Catégorisation</h3>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Module *</span>
            <select name="module_id" required class="champ">
                <option value="">Choisir un module</option>
                @foreach($modules as $m)
                    <option value="{{ $m->id }}" @selected(old('module_id') == $m->id)>{{ $m->code }} — {{ $m->intitule }} ({{ $m->semestre?->niveau?->code }} {{ $m->semestre?->code }})</option>
                @endforeach
            </select></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Session *</span>
            <select name="session" class="champ">
                <option value="normale" @selected(old('session', 'normale') === 'normale')>Normale</option>
                <option value="rattrapage" @selected(old('session') === 'rattrapage')>Rattrapage</option>
            </select></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Date de l'examen</span>
            <input type="date" name="date_examen" value="{{ old('date_examen') }}" class="champ"/></label>
        <button class="h-11 rounded-lg bg-primary text-white font-bold flex items-center justify-center gap-2">
            <span class="material-symbols-outlined">document_scanner</span> Importer et enregistrer
        </button>
    </div>
</form>

<div class="bg-white rounded-xl border border-[#e7ebf3] overflow-x-auto">
    <div class="px-6 py-4 border-b border-[#e7ebf3] font-bold">Feuilles importées</div>
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr><th class="px-5 py-3">Fichier</th><th class="px-5 py-3">Module</th><th class="px-5 py-3">Session</th><th class="px-5 py-3">Déposé par</th><th class="px-5 py-3">Date</th><th class="px-5 py-3">Statut</th><th class="px-5 py-3 text-right">Actions</th></tr>
        </thead>
        <tbody>
        @forelse($feuilles as $f)
            <tr class="border-t border-[#e7ebf3]">
                <td class="px-5 py-3"><div class="flex items-center gap-2"><span class="material-symbols-outlined {{ $f->type_fichier === 'pdf' ? 'text-red-500' : 'text-primary' }}">{{ $f->type_fichier === 'pdf' ? 'picture_as_pdf' : 'image' }}</span><div><p class="font-medium">{{ $f->nom_fichier }}</p><p class="text-xs text-[#4c669a]">{{ number_format($f->taille / 1048576, 2, ',', ' ') }} Mo</p></div></div></td>
                <td class="px-5 py-3">{{ $f->module?->code }}</td>
                <td class="px-5 py-3">{{ ucfirst($f->session) }}</td>
                <td class="px-5 py-3">{{ $f->enseignant?->nom_complet }}</td>
                <td class="px-5 py-3">{{ $f->created_at->format('d/m/Y H:i') }}</td>
                <td class="px-5 py-3">
                    <span class="px-2 py-1 rounded-full text-xs {{ \App\Models\FeuilleNote::COULEURS[$f->statut] ?? '' }}">{{ \App\Models\FeuilleNote::STATUTS[$f->statut] ?? $f->statut }}</span>
                    <p class="text-xs text-[#4c669a] mt-1">{{ \App\Models\FeuilleNote::STATUTS_OCR[$f->statut_ocr] ?? $f->statut_ocr }}</p>
                </td>
                <td class="px-5 py-3">
                    <div class="flex justify-end gap-2">
                        <a href="{{ route('importation.fichier', $f) }}" target="_blank" title="Voir le scan" class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-primary"><span class="material-symbols-outlined text-[20px]">visibility</span></a>
                        <a href="{{ route('notes.index', ['module_id' => $f->module_id, 'session' => $f->session, 'feuille' => $f->id]) }}" title="Saisir les notes" class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-primary"><span class="material-symbols-outlined text-[20px]">edit_note</span></a>
                        <form method="POST" action="{{ route('importation.destroy', $f) }}" onsubmit="return confirm('Supprimer ce scan ?')">@csrf @method('DELETE')
                            <button class="size-9 rounded-lg border border-[#e7ebf3] flex items-center justify-center text-[#4c669a] hover:text-red-600"><span class="material-symbols-outlined text-[20px]">delete</span></button></form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="px-5 py-8 text-center text-[#4c669a]">Aucune feuille importée.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div>{{ $feuilles->links() }}</div>
@endsection
