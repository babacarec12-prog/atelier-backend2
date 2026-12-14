<div class="entete">
    <div>
        <p class="etab">Université Amadou Hampâté Bâ</p>
        <p>{{ $semestre->niveau->filiere->departement?->nom ? 'Département '.$semestre->niveau->filiere->departement->nom : '' }}</p>
        <p>Filière : {{ $semestre->niveau->filiere->nom }}</p>
    </div>
    <div class="droite">
        <p>Année académique {{ $annee?->libelle }}</p>
        <p>Édité le {{ now()->format('d/m/Y') }}</p>
    </div>
</div>
