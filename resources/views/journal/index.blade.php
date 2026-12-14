@extends('layouts.app')
@section('titre', "Journal d'audit")
@section('contenu')
<div class="flex flex-wrap items-end justify-between gap-4">
    <div>
        <h1 class="text-3xl font-bold tracking-tight">Journal d'audit</h1>
        <p class="text-[#4c669a] mt-1">Qui a fait quoi, quand et pourquoi.</p>
    </div>
    <form method="GET" class="flex flex-wrap gap-2 items-end">
        <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Action</span>
            <select name="action" class="champ !h-11">
                <option value="">Toutes</option>
                @foreach($actions_disponibles as $action)
                    <option value="{{ $action }}" @selected(request('action') === $action)>{{ str_replace('_', ' ', $action) }}</option>
                @endforeach
            </select>
        </label>
        <label class="flex flex-col gap-1"><span class="text-xs font-medium text-[#4c669a]">Utilisateur</span>
            <input name="utilisateur" value="{{ request('utilisateur') }}" placeholder="Nom ou email" class="champ !h-11"/>
        </label>
        <button class="h-11 px-4 rounded-lg bg-primary text-white text-sm font-bold">Filtrer</button>
    </form>
</div>
<div class="bg-white rounded-xl border border-[#e7ebf3] overflow-x-auto">
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left"><tr><th class="px-4 py-3">Date</th><th class="px-4 py-3">Utilisateur</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Élément</th><th class="px-4 py-3">Avant</th><th class="px-4 py-3">Après</th><th class="px-4 py-3">Motif</th><th class="px-4 py-3">IP</th></tr></thead>
        <tbody>
        @forelse($entrees as $e)
            <tr class="border-t border-[#e7ebf3] align-top">
                <td class="px-4 py-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($e->created_at)->format('d/m/Y H:i:s') }}</td>
                <td class="px-4 py-3">{{ $e->prenom }} {{ $e->nom }}</td>
                <td class="px-4 py-3 font-medium">{{ str_replace('_', ' ', $e->action) }}</td>
                <td class="px-4 py-3">{{ $e->cible_type }} {{ $e->cible_id ? '#'.$e->cible_id : '' }}</td>
                <td class="px-4 py-3 text-xs text-[#4c669a] max-w-56 break-words">{{ \Illuminate\Support\Str::limit($e->anciennes_valeurs, 120) }}</td>
                <td class="px-4 py-3 text-xs text-[#4c669a] max-w-56 break-words">{{ \Illuminate\Support\Str::limit($e->nouvelles_valeurs, 120) }}</td>
                <td class="px-4 py-3">{{ $e->motif }}</td>
                <td class="px-4 py-3 text-xs">{{ $e->adresse_ip }}</td>
            </tr>
        @empty
            <tr><td colspan="8" class="px-5 py-8 text-center text-[#4c669a]">Journal vide.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div>{{ $entrees->links() }}</div>
@endsection
