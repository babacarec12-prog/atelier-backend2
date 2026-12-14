@extends('layouts.app')
@section('titre', 'Utilisateurs')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Comptes utilisateurs</h1>
    <p class="text-[#4c669a] mt-1">Rôles : Administrateur, Scolarité, Chef de filière, Enseignant.</p>
</div>
<div class="bg-white rounded-xl border border-[#e7ebf3] overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left"><tr><th class="px-5 py-3">Nom</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Rôle</th><th class="px-5 py-3">Département</th><th class="px-5 py-3">Dernière connexion</th><th class="px-5 py-3">État</th><th class="px-5 py-3"></th></tr></thead>
        <tbody>
        @foreach($utilisateurs as $u)
            <tr class="border-t border-[#e7ebf3]">
                <td class="px-5 py-3 font-medium">{{ $u->nom_complet }}</td>
                <td class="px-5 py-3">{{ $u->email }}</td>
                <td class="px-5 py-3"><span class="px-2 py-1 rounded-full text-xs bg-primary/10 text-primary">{{ $u->libelle_role }}</span></td>
                <td class="px-5 py-3">{{ $u->departement?->nom ?? '—' }}</td>
                <td class="px-5 py-3">{{ $u->derniere_connexion?->format('d/m/Y H:i') ?? 'Jamais' }}</td>
                <td class="px-5 py-3">{!! $u->actif ? '<span class="text-green-600">Actif</span>' : '<span class="text-red-600">Désactivé</span>' !!}</td>
                <td class="px-5 py-3 text-right">
                    @if($u->id !== auth()->id())
                        <form method="POST" action="{{ route('utilisateurs.basculer', $u) }}">@csrf @method('PATCH')
                            <button class="text-sm text-primary hover:underline">{{ $u->actif ? 'Désactiver' : 'Activer' }}</button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>
<form method="POST" action="{{ route('utilisateurs.store') }}" class="bg-white rounded-xl border border-[#e7ebf3] p-6 flex flex-col gap-4">
    @csrf
    <h3 class="font-bold flex items-center gap-2"><span class="material-symbols-outlined text-primary">person_add</span> Nouveau compte</h3>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Prénom *</span><input name="prenom" value="{{ old('prenom') }}" required class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Nom *</span><input name="nom" value="{{ old('nom') }}" required class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Email *</span><input type="email" name="email" value="{{ old('email') }}" required class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Téléphone</span><input name="telephone" value="{{ old('telephone') }}" class="champ"/></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Rôle *</span><select name="role" class="champ">@foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role') == $k)>{{ $v }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Département</span><select name="departement_id" class="champ"><option value="">—</option>@foreach($departements as $d)<option value="{{ $d->id }}">{{ $d->nom }}</option>@endforeach</select></label>
        <label class="flex flex-col gap-1"><span class="text-sm font-medium">Mot de passe * (8 caractères min.)</span><input type="password" name="password" required class="champ"/></label>
    </div>
    <div><button class="h-10 px-5 rounded-lg bg-primary text-white text-sm font-bold">Créer le compte</button></div>
</form>
@endsection
