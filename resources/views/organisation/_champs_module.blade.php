<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Code *</span>
        <input name="code" value="{{ old('code', $module->code) }}" required placeholder="INF-301" class="champ"/></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Intitulé *</span>
        <input name="intitule" value="{{ old('intitule', $module->intitule) }}" required class="champ"/></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Filière *</span>
        <select name="filiere_id" required class="champ">
            <option value="">Choisir</option>
            @foreach($filieres as $f)
                <option value="{{ $f->id }}" @selected(old('filiere_id', $module->filiere_id) == $f->id)>{{ $f->nom }}</option>
            @endforeach
        </select></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Semestre *</span>
        <select name="semestre_id" required class="champ">
            <option value="">Choisir</option>
            @foreach($semestres as $s)
                <option value="{{ $s->id }}" @selected(old('semestre_id', $module->semestre_id) == $s->id)>{{ $s->code }} — {{ $s->niveau->libelle }}</option>
            @endforeach
        </select></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Responsable (enseignant)</span>
        <select name="responsable_id" class="champ">
            <option value="">Non assigné</option>
            @foreach($enseignants as $u)
                <option value="{{ $u->id }}" @selected(old('responsable_id', $module->responsable_id) == $u->id)>{{ $u->nom_complet }} ({{ $u->libelle_role }})</option>
            @endforeach
        </select></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Statut *</span>
        <select name="statut" class="champ">
            @foreach(\App\Models\Module::STATUTS as $cle => $lib)
                <option value="{{ $cle }}" @selected(old('statut', $module->statut) == $cle)>{{ $lib }}</option>
            @endforeach
        </select></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Coefficient *</span>
        <input type="number" step="0.5" min="0.5" name="coefficient" value="{{ old('coefficient', $module->coefficient) }}" required class="champ"/></label>
    <label class="flex flex-col gap-1"><span class="text-sm font-medium">Crédits ECTS *</span>
        <input type="number" min="0" name="credits" value="{{ old('credits', $module->credits) }}" required class="champ"/></label>
    <label class="flex items-center gap-2 text-sm md:col-span-2">
        <input type="checkbox" name="cloture" value="1" @checked(old('cloture', $module->cloture)) class="rounded border-[#cfd7e7] text-primary"/> Module clôturé
    </label>
</div>
