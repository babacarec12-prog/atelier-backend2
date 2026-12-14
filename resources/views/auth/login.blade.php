<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"/>
<meta content="width=device-width, initial-scale=1.0" name="viewport"/>
<title>EduSecure - Connexion</title>
<link href="https://fonts.googleapis.com/css2?family=Lexend:wght@300;400;500;600;700&amp;display=swap" rel="stylesheet"/>
<link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet"/>
<script src="https://cdn.tailwindcss.com?plugins=forms"></script>
<script>tailwind.config = { theme: { extend: { colors: { primary: "#135bec" }, fontFamily: { display: ["Lexend", "sans-serif"] } } } }</script>
</head>
<body class="min-h-screen bg-[#f6f6f8] font-display flex items-center justify-center p-6">
<div class="w-full max-w-md">
    <div class="flex items-center justify-center gap-3 mb-8">
        <div class="flex items-center justify-center size-12 rounded-xl bg-primary text-white">
            <span class="material-symbols-outlined" style="font-variation-settings:'FILL' 1">security</span>
        </div>
        <div>
            <h1 class="text-2xl font-bold leading-none">EduSecure</h1>
            <p class="text-[#4c669a] text-sm mt-1">Plateforme de gestion des notes</p>
        </div>
    </div>
    <form method="POST" action="{{ route('login') }}" class="bg-white rounded-xl border border-[#e7ebf3] shadow-sm p-8 flex flex-col gap-5">
        @csrf
        <div>
            <h2 class="text-xl font-bold">Connexion</h2>
            <p class="text-sm text-[#4c669a]">Connectez-vous avec votre compte.</p>
        </div>
        @if($errors->any())
            <div class="p-3 rounded-lg bg-red-50 border border-red-200 text-red-700 text-sm">{{ $errors->first() }}</div>
        @endif
        <label class="flex flex-col gap-2">
            <span class="text-sm font-medium">Adresse email</span>
            <input type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="h-11 rounded-lg border-[#cfd7e7] bg-[#f8f9fc] text-sm focus:border-primary"/>
        </label>
        <label class="flex flex-col gap-2">
            <span class="text-sm font-medium">Mot de passe</span>
            <input type="password" name="password" required
                   class="h-11 rounded-lg border-[#cfd7e7] bg-[#f8f9fc] text-sm focus:border-primary"/>
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" class="rounded border-[#cfd7e7] text-primary"/> Se souvenir de moi
        </label>
        <button class="h-11 rounded-lg bg-primary text-white font-bold hover:bg-blue-700">Se connecter</button>
    </form>
</div>
</body>
</html>
