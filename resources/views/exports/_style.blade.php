<style>
    * { box-sizing: border-box; }
    body { font-family: Arial, Helvetica, sans-serif; color: #111; margin: 0; background: #e5e7eb; font-size: 12px; }
    .page { background: #fff; width: 210mm; min-height: 297mm; margin: 10mm auto; padding: 14mm 14mm; }
    .page.paysage { width: 297mm; min-height: 210mm; }
    .entete { display: flex; justify-content: space-between; border-bottom: 2px solid #135bec; padding-bottom: 8px; margin-bottom: 14px; }
    .entete p { margin: 2px 0; } .entete .etab { font-weight: bold; font-size: 15px; color: #135bec; } .droite { text-align: right; }
    h1 { text-align: center; font-size: 18px; letter-spacing: 1px; margin: 8px 0 2px; }
    .sous-titre { text-align: center; margin: 0 0 14px; color: #444; }
    table { width: 100%; border-collapse: collapse; margin: 8px 0; }
    th, td { border: 1px solid #9ca3af; padding: 5px 6px; text-align: left; }
    th { background: #e8eefc; font-size: 11px; }
    .c { text-align: center; } .r { text-align: right; } .rouge { color: #b91c1c; } .gras { font-weight: bold; }
    .infos td { border: none; padding: 2px 4px; }
    .resultat { display: flex; gap: 10px; margin-top: 12px; }
    .resultat div { flex: 1; border: 1px solid #9ca3af; padding: 8px; text-align: center; }
    .resultat b { display: block; font-size: 16px; margin-top: 3px; }
    .signatures { display: flex; justify-content: space-between; margin-top: 36px; }
    .signatures div { width: 45%; text-align: center; } .signatures .ligne { margin-top: 50px; border-top: 1px solid #555; padding-top: 4px; }
    .note-bas { margin-top: 18px; font-size: 10px; color: #555; text-align: center; }
    .barre { position: sticky; top: 0; background: #135bec; color: #fff; padding: 10px; text-align: center; z-index: 5; }
    .barre button { background: #fff; color: #135bec; border: 0; padding: 8px 18px; border-radius: 6px; font-weight: bold; cursor: pointer; font-size: 14px; }
    @media print {
        body { background: #fff; } .barre { display: none; }
        .page { margin: 0; width: auto; min-height: auto; padding: 0; page-break-after: always; }
        .page:last-child { page-break-after: auto; }
        @page { size: A4; margin: 12mm; }
    }
</style>
