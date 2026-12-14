@extends('layouts.app')
@section('titre', 'Paramètres')
@section('contenu')
@php $u = auth()->user(); @endphp
<div>
    <h1 class="text-3xl font-bold tracking-tight">Profil et Compte</h1>
    <p class="text-[#4c669a] mt-1">Gérez vos informations personnelles et la sécurité de votre compte.</p>
</div>
<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col items-center text-center gap-2">
        <div class="size-20 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center">{{ mb_strtoupper(mb_substr($u->prenom, 0, 1).mb_substr($u->nom, 0, 1)) }}</div>
        <p class="font-bold text-lg">{{ $u->nom_complet }}</p>
        <p class="text-sm text-[#4c669a]">{{ $u->email }}</p>
        <span class="px-3 py-1 rounded-full text-xs bg-primary/10 text-primary flex items-center gap-1"><span class="material-symbols-outlined text-[16px]">verified_user</span>{{ $u->libelle_role }}</span>
        <p class="text-xs text-[#4c669a] mt-2">Dernière connexion : {{ $u->derniere_connexion?->format('d/m/Y à H:i') ?? '—' }}</p>
    </div>
    <form method="POST" action="{{ route('parametres.update') }}" class="lg:col-span-2 bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
        @csrf @method('PUT')
        <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">person</span> Informations Personnelles</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <label class="flex flex-col gap-1"><span class="text-sm font-medium">Prénom</span><input name="prenom" value="{{ old('prenom', $u->prenom) }}" required class="champ"/></label>
            <label class="flex flex-col gap-1"><span class="text-sm font-medium">Nom</span><input name="nom" value="{{ old('nom', $u->nom) }}" required class="champ"/></label>
            <label class="flex flex-col gap-1"><span class="text-sm font-medium">Adresse Email</span><input type="email" name="email" value="{{ old('email', $u->email) }}" required class="champ"/></label>
            <label class="flex flex-col gap-1"><span class="text-sm font-medium">Téléphone</span><input name="telephone" value="{{ old('telephone', $u->telephone) }}" class="champ"/></label>
            <label class="flex flex-col gap-1 md:col-span-2"><span class="text-sm font-medium">Département académique</span>
                <select name="departement_id" class="champ"><option value="">—</option>@foreach($departements as $d)<option value="{{ $d->id }}" @selected(old('departement_id', $u->departement_id) == $d->id)>{{ $d->nom }}</option>@endforeach</select></label>
        </div>
        <div><button class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold">Sauvegarder</button></div>
    </form>
</div>
<form method="POST" action="{{ route('parametres.password') }}" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
    @csrf @method('PUT')
    <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">lock_reset</span> Changer le mot de passe</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Mot de passe actuel</span><input type="password" name="actuel" required class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Nouveau mot de passe</span><input type="password" name="password" required class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Confirmer</span><input type="password" name="password_confirmation" required class="champ"/></label>
    </div>
    <div><button class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold">Mettre à jour</button></div>
</form>
@endsection
