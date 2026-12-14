<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8"/>
<title>PV de délibération — {{ $semestre->niveau->libelle }} {{ $semestre->code }}</title>
@include('exports._style')
<style>@media print { @page { size: A4 landscape; margin: 10mm; } } td, th { font-size: 10.5px; }</style>
</head>
<body>
<div class="barre">PV de délibération — <button onclick="window.print()">🖨 Imprimer</button></div>
<div class="page paysage">
    @include('exports._entete')
    <h1>PROCÈS-VERBAL DE DÉLIBÉRATION</h1>
    <p class="sous-titre">{{ $semestre->niveau->libelle }} — {{ $semestre->libelle }} ({{ $semestre->code }}) — Session {{ $libelle_session }}</p>

    <table>
        <thead>
            <tr>
                <th class="c">Rang</th><th>Matricule</th><th>Nom et prénom</th>
                @foreach($semestre->modules as $m)
                    <th class="c">{{ $m->code }}<br><span style="font-weight:normal">coef {{ $m->coefficient }}</span></th>
                @endforeach
                <th class="c">Moyenne</th><th class="c">Crédits</th><th class="c">Mention</th><th>Décision</th>
            </tr>
        </thead>
        <tbody>
        @foreach($lignes as $l)
            <tr>
                <td class="c">{{ $l['rang'] ?? '—' }}</td>
                <td>{{ $l['etudiant']->matricule }}</td>
                <td>{{ $l['etudiant']->nom_complet }}</td>
                @foreach($l['lignes'] as $c)
                    <td class="c {{ $c['moyenne'] !== null && $c['moyenne'] < 10 ? 'rouge' : '' }}">{{ $c['moyenne'] !== null ? number_format($c['moyenne'], 2, ',', '') : '—' }}</td>
                @endforeach
                <td class="c gras {{ $l['moyenne'] !== null && $l['moyenne'] < 10 ? 'rouge' : '' }}">{{ $l['moyenne'] !== null ? number_format($l['moyenne'], 2, ',', '') : '—' }}</td>
                <td class="c">{{ $l['credits'] }}/{{ $l['credits_total'] }}</td>
                <td class="c">{{ $l['mention'] }}</td>
                <td class="gras {{ $l['decision'] === 'Ajourné(e)' ? 'rouge' : '' }}">{{ $l['decision'] }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <div class="resultat">
        <div>Effectif<b>{{ $stats['effectif'] }}</b></div>
        <div>Admis<b>{{ $stats['admis'] }}</b></div>
        <div>Taux de réussite<b>{{ number_format($stats['taux'], 1, ',', '') }} %</b></div>
        <div>Moyenne de la promotion<b>{{ $stats['moyenne'] !== null ? number_format($stats['moyenne'], 2, ',', '') : '—' }}</b></div>
    </div>

    <div class="signatures">
        <div>Le Président du jury<div class="ligne">Signature</div></div>
        <div>Les membres du jury<div class="ligne">Signatures</div></div>
    </div>
</div>
</body>
</html>
