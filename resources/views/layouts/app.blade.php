<!DOCTYPE html>
<html class="light" lang="fr">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>EduSecure - @yield('titre', 'Gestion des notes')</title>
<link href="https://fonts.googleapis.com" rel="preconnect"/>
<link crossorigin="" href="https://fonts.gstatic.com" rel="preconnect"/>
<link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
<script>
    tailwind.config = {
        theme: { extend: {
            colors: { "primary": "#135bec", "background-light": "#f6f6f8" },
            fontFamily: { "display": ["Lexend", "sans-serif"] },
        } },
    }
</script>
<style>
    .material-symbols-outlined { font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .icon-filled { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .champ { height: 2.75rem; border-radius: .5rem; border-color: #cfd7e7; background: #f8f9fc; font-size: .875rem; }
    .champ:focus { border-color: #135bec; --tw-ring-color: rgba(19, 91, 236, .2); }
</style>
</head>
<body class="bg-background-light font-display text-[#0d121b]">
@php
    $u = auth()->user();
    $menu = [
        ['dashboard', 'dashboard', 'Tableau de Bord', null],
        ['etudiants.index', 'groups', 'Étudiants', ['administrateur', 'scolarite', 'chef_filiere']],
        ['organisation.index', 'account_tree', 'Filières & Modules', ['administrateur', 'scolarite', 'chef_filiere']],
        ['importation.index', 'document_scanner', 'Importation / Scans', ['administrateur', 'enseignant', 'chef_filiere']],
        ['notes.index', 'edit_note', 'Saisie des Notes', ['administrateur', 'enseignant', 'chef_filiere']],
        ['validation.index', 'fact_check', 'Validation des Notes', ['administrateur', 'scolarite', 'chef_filiere']],
        ['exports.index', 'print', 'Bulletins & Exports', ['administrateur', 'scolarite', 'chef_filiere']],
        ['journal.index', 'history', "Journal d'audit", ['administrateur']],
        ['utilisateurs.index', 'manage_accounts', 'Utilisateurs', ['administrateur']],
        ['parametres', 'settings', 'Paramètres', null],
    ];
@endphp
<div class="flex min-h-screen w-full">
<aside class="hidden md:flex flex-col w-64 shrink-0 bg-white border-r border-[#e7ebf3] p-4 justify-between sticky top-0 h-screen">
    <div class="flex flex-col gap-6">
        <div class="flex items-center gap-3 px-2">
            <div class="flex items-center justify-center size-10 rounded-xl bg-primary text-white">
                <span class="material-symbols-outlined icon-filled">security</span>
            </div>
            <div>
                <h1 class="text-lg font-bold leading-none">EduSecure</h1>
                <p class="text-[#4c669a] text-xs mt-1">Gestion des notes</p>
            </div>
        </div>
        <nav class="flex flex-col gap-1">
            @foreach($menu as [$route, $icone, $libelle, $roles])
                @if(!$roles || $u->aRole(...$roles))
                    @php $actif = request()->routeIs(\Illuminate\Support\Str::before($route, '.').'*') || request()->routeIs($route); @endphp
                    <a href="{{ route($route) }}"
                       class="flex items-center gap-3 px-3 py-2.5 rounded-lg {{ $actif ? 'bg-primary/10 text-primary' : 'text-[#4c669a] hover:bg-[#f8f9fc]' }}">
                        <span class="material-symbols-outlined {{ $actif ? 'icon-filled' : '' }} text-[22px]">{{ $icone }}</span>
                        <span class="text-sm font-medium">{{ $libelle }}</span>
                    </a>
                @endif
            @endforeach
        </nav>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="w-full flex items-center gap-3 px-3 py-2.5 rounded-lg text-[#e73908] hover:bg-red-50">
            <span class="material-symbols-outlined text-[22px]">logout</span>
            <span class="text-sm font-medium">Déconnexion</span>
        </button>
    </form>
</aside>

<main class="flex flex-col flex-1 min-w-0">
    <header class="flex items-center justify-between border-b border-[#e7ebf3] bg-white px-6 py-4 sticky top-0 z-10">
        <h2 class="text-xl font-bold tracking-tight">@yield('titre')</h2>
        <div class="flex items-center gap-3">
            <div class="text-right hidden sm:block">
                <p class="text-sm font-bold leading-tight">{{ $u->nom_complet }}</p>
                <p class="text-xs text-[#4c669a]">{{ $u->libelle_role }}</p>
            </div>
            <div class="flex items-center justify-center size-10 rounded-full bg-primary/10 text-primary font-bold">
                {{ mb_strtoupper(mb_substr($u->prenom, 0, 1).mb_substr($u->nom, 0, 1)) }}
            </div>
        </div>
    </header>

    <div class="flex-1 p-6 md:p-8">
        <div class="max-w-7xl mx-auto flex flex-col gap-6">
            @if(session('success'))
                <div class="flex items-center gap-3 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700">
                    <span class="material-symbols-outlined icon-filled">check_circle</span>
                    <p class="text-sm font-medium">{{ session('success') }}</p>
                </div>
            @endif
            @if(session('erreur'))
                <div class="flex items-center gap-3 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
                    <span class="material-symbols-outlined icon-filled">error</span>
                    <p class="text-sm font-medium">{{ session('erreur') }}</p>
                </div>
            @endif
            @if($errors->any())
                <div class="flex gap-3 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700">
                    <span class="material-symbols-outlined icon-filled">error</span>
                    <ul class="text-sm list-disc pl-4">
                        @foreach($errors->all() as $erreur)
                            <li>{{ $erreur }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('contenu')
        </div>
    </div>
</main>
</div>
</body>
</html>
