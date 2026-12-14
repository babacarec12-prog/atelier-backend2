@extends('layouts.app')
@section('titre', 'Tableau de Bord')
@section('contenu')
<div>
    <h1 class="text-3xl font-bold tracking-tight">Bonjour, {{ auth()->user()->prenom }}</h1>
    <p class="text-[#4c669a] mt-1">Voici l'état de la plateforme aujourd'hui.</p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    @foreach([
        ['groups', 'Étudiants', $stats['etudiants'], 'bg-blue-50 text-primary'],
        ['view_module', 'Modules actifs', $stats['modules'], 'bg-purple-50 text-purple-600'],
        ['description', 'Feuilles scannées', $stats['feuilles'], 'bg-cyan-50 text-cyan-600'],
        ['pending_actions', 'Notes à valider', $stats['en_attente'], 'bg-amber-50 text-amber-600'],
        ['task_alt', 'Notes validées', $stats['validees'], 'bg-green-50 text-green-600'],
    ] as [$icone, $libelle, $valeur, $couleur])
        <div class="bg-white rounded-xl border border-[#e7ebf3] p-5 flex flex-col gap-3">
            <div class="size-10 rounded-lg flex items-center justify-center {{ $couleur }}">
                <span class="material-symbols-outlined">{{ $icone }}</span>
            </div>
            <div>
                <p class="text-sm text-[#4c669a]">{{ $libelle }}</p>
                <p class="text-2xl font-bold">{{ $valeur }}</p>
            </div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 bg-white rounded-xl border border-[#e7ebf3] p-6">
        <h3 class="font-bold mb-4">Répartition des moyennes</h3>
        @php $max = max(1, max($repartition)); @endphp
        <div class="flex items-end gap-4 h-48">
            @foreach($repartition as $tranche => $nb)
                <div class="flex-1 flex flex-col items-center gap-2 h-full justify-end">
                    <span class="text-xs font-bold">{{ $nb }}</span>
                    <div class="w-full rounded-t-md {{ in_array($tranche, ['0-8', '8-10']) ? 'bg-red-400' : 'bg-primary' }}"
                         style="height: {{ max(4, $nb / $max * 100) }}%"></div>
                    <span class="text-xs text-[#4c669a]">{{ $tranche }}</span>
                </div>
            @endforeach
        </div>
    </div>

    <div class="bg-white rounded-xl border border-[#e7ebf3] p-6">
        <h3 class="font-bold mb-4">Alertes</h3>
        <div class="flex flex-col gap-3">
            @forelse(array_slice($alertes, 0, 6) as [$type, $titre, $message])
                <div class="flex gap-3 p-3 rounded-lg {{ $type === 'error' ? 'bg-red-50' : 'bg-amber-50' }}">
                    <span class="material-symbols-outlined {{ $type === 'error' ? 'text-red-500' : 'text-amber-500' }}">{{ $type === 'error' ? 'error' : 'warning' }}</span>
                    <div>
                        <p class="text-sm font-bold">{{ $titre }}</p>
                        <p class="text-xs text-[#4c669a]">{{ $message }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-[#4c669a]">Aucune alerte.</p>
            @endforelse
            @if(count($alertes) > 6)
                <p class="text-xs text-[#4c669a]">+ {{ count($alertes) - 6 }} autre(s) alerte(s).</p>
            @endif
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-[#e7ebf3]">
    <div class="px-6 py-4 border-b border-[#e7ebf3] font-bold">Activités récentes</div>
    <table class="w-full text-sm">
        <thead class="bg-[#f8f9fc] text-[#4c669a] text-left">
            <tr><th class="px-6 py-3">Date</th><th class="px-6 py-3">Utilisateur</th><th class="px-6 py-3">Action</th><th class="px-6 py-3">Élément</th></tr>
        </thead>
        <tbody>
            @forelse($activites as $a)
                <tr class="border-t border-[#e7ebf3]">
                    <td class="px-6 py-3 text-[#4c669a]">{{ \Carbon\Carbon::parse($a->created_at)->format('d/m/Y H:i') }}</td>
                    <td class="px-6 py-3">{{ $a->prenom }} {{ $a->nom }}</td>
                    <td class="px-6 py-3">{{ str_replace('_', ' ', ucfirst($a->action)) }}</td>
                    <td class="px-6 py-3 text-[#4c669a]">{{ $a->cible_type }} {{ $a->cible_id ? '#'.$a->cible_id : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="4" class="px-6 py-6 text-center text-[#4c669a]">Aucune activité.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
