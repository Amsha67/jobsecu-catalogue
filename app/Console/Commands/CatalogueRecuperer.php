<?php

namespace App\Console\Commands;

use Anthropic\Client;
use App\Console\Commands\Concerns\SheetResultats;
use App\Services\FicheLotService;
use App\Services\GoogleSheetsService;
use Illuminate\Console\Command;

/**
 * Récupère les résultats d'un lot envoyé par catalogue:envoyer et les écrit
 * dans le sheet résultats (jamais dans le sheet client).
 *
 *   php artisan catalogue:recuperer            (dernier lot envoyé)
 *   php artisan catalogue:recuperer msgbatch_…  (un lot précis)
 */
class CatalogueRecuperer extends Command
{
    use SheetResultats;

    protected $signature = 'catalogue:recuperer {lot? : identifiant du lot (par défaut : le dernier envoyé)}';

    protected $description = 'Récupère les résultats d\'un lot de fiches et les écrit dans le sheet résultats';

    public function handle(): int
    {
        $chemin = $this->fichierEtat($this->argument('lot'));
        if (!$chemin) {
            $this->error('Aucun lot trouvé dans storage/app/lots. Lance d\'abord catalogue:envoyer.');
            return self::FAILURE;
        }
        $etat = json_decode(file_get_contents($chemin), true);
        if (!empty($etat['recupere_le'])) {
            $this->warn("Le lot {$etat['lot']} a déjà été récupéré le {$etat['recupere_le']}. Rien n'est réécrit.");
            return self::SUCCESS;
        }

        $client = new Client(apiKey: config('services.anthropic.key') ?: null);
        $lot = $client->messages->batches->retrieve($etat['lot']);
        $c = $lot->requestCounts;
        if ($lot->processingStatus !== 'ended') {
            $this->info("Lot {$etat['lot']} pas encore terminé : {$c->processing} en cours, {$c->succeeded} réussies. Réessaie dans quelques minutes.");
            return self::SUCCESS;
        }

        $service = new FicheLotService($etat['famille']);
        $famille = $service->famille();
        $references = (new GoogleSheetsService())->lireColonneA($famille['onglet_source']);
        $sheet = $this->sheetResultats();
        $sheet->creerOngletSiAbsent($famille['onglet_ia'], $service->entetes());

        $lignes = [];
        $total = 0.0;
        foreach ($client->messages->batches->resultsStream($etat['lot']) as $entree) {
            $fiche = $etat['fiches'][$entree->customID] ?? ['fichier' => $entree->customID];
            $resultat = $entree->result;
            if ($resultat->type === 'succeeded') {
                [$donnees, $alertes] = FicheLotService::lireReponse($resultat->message);
                $cout = FicheLotService::cout($resultat->message->usage, lot: true);
            } else {
                [$donnees, $alertes, $cout] = [null, ["Requête {$resultat->type} : à relancer"], 0.0];
            }
            $fiche = $service->completerRapprochement($fiche, $donnees, $references);
            $alertes = array_merge($service->alertesRapprochement($fiche), $alertes);
            $total += $cout;
            $lignes[] = $service->ligne($fiche, $donnees, $alertes, $cout);
        }
        foreach ($etat['ignorees'] ?? [] as [$nom, $raison]) {
            $lignes[] = $service->ligne(['fichier' => $nom], null, [$raison], 0.0);
        }

        // Tri par ligne du sheet client pour faciliter la relecture
        usort($lignes, fn($a, $b) => ((int) $a[1] ?: PHP_INT_MAX) <=> ((int) $b[1] ?: PHP_INT_MAX));

        foreach (array_chunk($lignes, 200) as $paquet) {
            $sheet->ajouterLignes($famille['onglet_ia'], $paquet);
        }
        $csv = $this->sauverCsv("{$service->cleFamille}-{$etat['lot']}", $service->entetes(), $lignes);

        $etat['recupere_le'] = date('c');
        file_put_contents($chemin, json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info(sprintf('%d ligne(s) écrites dans l\'onglet « %s » du sheet résultats. Coût réel : %.4f $.', count($lignes), $famille['onglet_ia'], $total));
        $this->info("Copie locale : {$csv}");
        $this->info("Réussies : {$c->succeeded}, en erreur : {$c->errored}, expirées : {$c->expired}.");
        return self::SUCCESS;
    }

    private function fichierEtat(?string $lot): ?string
    {
        $dossier = storage_path('app/lots');
        if ($lot) {
            $chemin = "{$dossier}/{$lot}.json";
            return file_exists($chemin) ? $chemin : null;
        }
        $fichiers = glob("{$dossier}/msgbatch_*.json") ?: [];
        usort($fichiers, fn($a, $b) => filemtime($b) <=> filemtime($a));
        return $fichiers[0] ?? null;
    }
}
