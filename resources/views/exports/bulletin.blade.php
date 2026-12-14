<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"/>
<title>Bulletins — {{ $semestre->niveau->libelle }} {{ $semestre->code }}</title>
@include('exports._style')
</head>
<body>
<div class="barre">{{ $bulletins->count() }} bulletin(s) — <button onclick="window.print()">🖨 Imprimer</button></div>
@foreach($bulletins as $b)
<div class="page">
    @include('exports._entete')
    <h1>BULLETIN DE NOTES</h1>
    <p class="sous-titre">{{ $semestre->libelle }} ({{ $semestre->code }}) — Session {{ $libelle_session }}</p>

    <table class="infos">
        <tr><td><b>Nom et prénom :</b> {{ $b['etudiant']->nom_complet }}</td><td><b>Matricule :</b> {{ $b['etudiant']->matricule }}</td></tr>
        <tr><td><b>Niveau :</b> {{ $semestre->niveau->libelle }}</td><td><b>Date de naissance :</b> {{ $b['etudiant']->date_naissance?->format('d/m/Y') ?? '—' }}</td></tr>
    </table>

    <table>
        <thead>
            <tr><th>Code</th><th>Module</th><th class="c">Coef.</th><th class="c">Crédits</th><th class="c">CC</th><th class="c">Examen</th><th class="c">Moyenne /20</th><th class="c">Crédits obtenus</th><th>Résultat</th></tr>
        </thead>
        <tbody>
        @foreach($b['lignes'] as $l)
            @php
                $n = $l['note'];
                $continu = $n ? collect([$n->note_devoir, $n->note_tp, $n->note_cc])->filter(fn ($v) => $v !== null) : collect();
            @endphp
            <tr>
                <td>{{ $l['module']->code }}</td>
                <td>{{ $l['module']->intitule }}</td>
                <td class="c">{{ $l['module']->coefficient }}</td>
                <td class="c">{{ $l['module']->credits }}</td>
                <td class="c">{{ $continu->isNotEmpty() ? number_format($continu->avg(), 2, ',', '') : '—' }}</td>
                <td class="c">{{ $n?->note_examen !== null ? number_format($n->note_examen, 2, ',', '') : '—' }}</td>
                <td class="c gras {{ $l['moyenne'] !== null && $l['moyenne'] < 10 ? 'rouge' : '' }}">{{ $l['moyenne'] !== null ? number_format($l['moyenne'], 2, ',', '') : 'Non validée' }}</td>
                <td class="c">{{ $l['moyenne'] !== null && $l['moyenne'] >= 10 ? $l['module']->credits : 0 }}</td>
                <td>{{ $l['moyenne'] === null ? '—' : ($l['moyenne'] >= 10 ? 'Validé' : 'Non validé') }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="resultat">
        <div>Moyenne du semestre<b class="{{ $b['moyenne'] !== null && $b['moyenne'] < 10 ? 'rouge' : '' }}">{{ $b['moyenne'] !== null ? number_format($b['moyenne'], 2, ',', '').' / 20' : '—' }}</b></div>
        <div>Crédits obtenus<b>{{ $b['credits'] }} / {{ $b['credits_total'] }}</b></div>
        <div>Rang<b>{{ $b['rang'] ? $b['rang'].($b['rang'] == 1 ? 'er' : 'e').' / '.$b['effectif'] : '—' }}</b></div>
        <div>Mention<b>{{ $b['mention'] }}</b></div>
        <div>Décision du jury<b class="{{ $b['decision'] === 'Ajourné(e)' ? 'rouge' : '' }}">{{ $b['decision'] }}</b></div>
    </div>

    <div class="signatures">
        <div>L'étudiant(e)<div class="ligne">Signature</div></div>
        <div>Le Chef de Département<div class="ligne">Signature et cachet</div></div>
    </div>
    <p class="note-bas">Document généré automatiquement par EduSecure. Moyenne d'un module = 40 % contrôle continu + 60 % examen. Toute modification manuelle invalide ce document.</p>
</div>
@endforeach
</body>
</html>
