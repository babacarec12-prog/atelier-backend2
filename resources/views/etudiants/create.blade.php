@extends('layouts.app')
@section('titre', 'Gestion des Étudiants')
@section('contenu')
@php $edition = $etudiant->exists; @endphp
<div class="max-w-4xl w-full mx-auto flex flex-col gap-6">
    <div>
        <div class="flex items-center gap-2 text-sm text-[#4c669a] mb-2">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-1 hover:text-primary"><span class="material-symbols-outlined text-[18px]">home</span>Accueil</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            <a href="{{ route('etudiants.index') }}" class="hover:text-primary">Étudiants</a>
            <span class="material-symbols-outlined text-[16px]">chevron_right</span>
            <span class="text-[#0d121b] font-medium">{{ $edition ? 'Modifier' : 'Nouvel étudiant' }}</span>
        </div>
        <h1 class="text-3xl font-bold tracking-tight">{{ $edition ? 'Modifier un étudiant' : 'Ajouter un étudiant' }}</h1>
        <p class="text-[#4c669a] mt-1">Renseignez les informations de l'étudiant et son inscription.</p>
    </div>

    <form method="POST" action="{{ $edition ? route('etudiants.update', $etudiant) : route('etudiants.store') }}" class="bg-white rounded-xl border border-[#e7ebf3] shadow-sm">
        @csrf
        @if($edition) @method('PUT') @endif
        <div class="flex items-center gap-2 px-6 py-4 border-b border-[#e7ebf3]">
            <span class="material-symbols-outlined text-primary">person</span>
            <h3 class="font-bold">Informations Personnelles</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-6">
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Matricule <span class="text-red-500">*</span></span>
                <input name="matricule" value="{{ old('matricule', $etudiant->matricule) }}" required placeholder="2025-0001" class="champ"/></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Groupe</span>
                <input name="groupe" value="{{ old('groupe', $etudiant->groupe) }}" placeholder="Groupe A" class="champ"/></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Prénom <span class="text-red-500">*</span></span>
                <input name="prenom" value="{{ old('prenom', $etudiant->prenom) }}" required class="champ"/></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Nom <span class="text-red-500">*</span></span>
                <input name="nom" value="{{ old('nom', $etudiant->nom) }}" required class="champ"/></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Adresse Email</span>
                <input type="email" name="email" value="{{ old('email', $etudiant->email) }}" placeholder="prenom.nom@uahb.sn" class="champ"/></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Date de naissance</span>
                <input type="date" name="date_naissance" value="{{ old('date_naissance', $etudiant->date_naissance?->format('Y-m-d')) }}" class="champ"/></label>
        </div>
        <div class="flex items-center gap-2 px-6 py-4 border-y border-[#e7ebf3]">
            <span class="material-symbols-outlined text-primary">school</span>
            <h3 class="font-bold">Inscription</h3>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 p-6">
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Niveau / Filière <span class="text-red-500">*</span></span>
                <select name="niveau_id" required class="champ">
                    <option value="">Sélectionner un niveau</option>
                    @foreach($niveaux as $niveau)
                        <option value="{{ $niveau->id }}" @selected(old('niveau_id', $etudiant->niveau_id) == $niveau->id)>{{ $niveau->libelle }}</option>
                    @endforeach
                </select></label>
            <label class="flex flex-col gap-2"><span class="text-sm font-medium">Année académique <span class="text-red-500">*</span></span>
                <select name="annee_academique_id" required class="champ">
                    @foreach($annees as $annee)
                        <option value="{{ $annee->id }}" @selected(old('annee_academique_id', $etudiant->annee_academique_id) == $annee->id)>{{ $annee->libelle }}</option>
                    @endforeach
                </select></label>
        </div>
        <div class="flex justify-end gap-3 px-6 py-4 border-t border-[#e7ebf3] bg-[#f8f9fc] rounded-b-xl">
            <a href="{{ route('etudiants.index') }}" class="h-10 px-5 flex items-center rounded-lg border border-[#cfd7e7] bg-white text-sm font-medium">Annuler</a>
            <button type="submit" class="flex items-center gap-2 h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold hover:bg-blue-700">
                <span class="material-symbols-outlined text-[20px]">{{ $edition ? 'save' : 'person_add' }}</span>
                {{ $edition ? 'Enregistrer' : "Ajouter l'étudiant" }}
            </button>
        </div>
    </form>
</div>
@endsection
