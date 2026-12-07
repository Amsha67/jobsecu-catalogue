<?php

namespace App\Console\Commands\Concerns;

use App\Services\GoogleSheetsService;

trait SheetResultats
{
    /**
     * Ouvre le sheet résultats. Refuse d'écrire si ce n'est pas un sheet séparé
     * du sheet client : le sheet client n'est jamais modifié.
     */
    protected function sheetResultats(): GoogleSheetsService
    {
        $ia = trim((string) config('services.google.spreadsheet_id_ia'));
        $client = trim((string) config('services.google.spreadsheet_id'));

        if ($ia === '') {
            throw new \RuntimeException('GOOGLE_SPREADSHEET_ID_IA est vide dans .env : indique l\'identifiant du sheet résultats (pas celui du client).');
        }
        if ($ia === $client) {
            throw new \RuntimeException('GOOGLE_SPREADSHEET_ID_IA est le sheet du client. Les résultats doivent aller dans un sheet séparé.');
        }
        return new GoogleSheetsService($ia);
    }

    /** Sauvegarde locale des lignes en CSV (storage/app/lots/). */
    protected function sauverCsv(string $nom, array $entetes, array $lignes): string
    {
        $dossier = storage_path('app/lots');
        @mkdir($dossier, 0775, true);
        $chemin = "{$dossier}/{$nom}.csv";
        $neuf = !file_exists($chemin);
        $f = fopen($chemin, 'a');
        if ($neuf) {
            fwrite($f, "\xEF\xBB\xBF");
            fputcsv($f, $entetes, ';', '"', '');
        }
        foreach ($lignes as $l) {
            fputcsv($f, $l, ';', '"', '');
        }
        fclose($f);
        return $chemin;
    }
}
