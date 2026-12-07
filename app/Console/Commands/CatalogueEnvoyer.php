<?php

namespace App\Console\Commands;

use Anthropic\Client;
use App\Console\Commands\Concerns\SheetResultats;
use App\Services\FicheLotService;
use App\Services\GoogleSheetsService;
use Illuminate\Console\Command;

/**
 * Envoie un dossier de fiches PDF à Claude.
 *
 *   php artisan catalogue:envoyer mains "C:\Fiches\Mains" --test=10   (10 fiches, réponse immédiate)
 *   php artisan catalogue:envoyer mains "C:\Fiches\Mains"             (tout le dossier en un lot, moitié prix)
 *   php artisan catalogue:envoyer mains "C:\Fiches\Mains" --simulation (aucun appel payant)
 */
class CatalogueEnvoyer extends Command
{
    use SheetResultats;

    protected $signature = 'catalogue:envoyer
        {famille : famille à traiter (ex. mains)}
        {dossier : dossier contenant les fiches PDF}
        {--test= : traite seulement N fiches, tout de suite, sans lot}
        {--simulation : n\'appelle pas Claude, montre seulement ce qui serait envoyé}';

    private array $references = [];

    protected $description = 'Envoie les fiches PDF d\'un dossier à Claude (Haiku 5.5) et prépare les résultats';

    public function handle(): int
    {
        // Certains PDF contiennent de grosses images : on laisse plus de mémoire à l'extraction
        ini_set('memory_limit', '2048M');

        $service = new FicheLotService($this->argument('famille'));
        $famille = $service->famille();
        $test = $this->option('test') !== null ? max(1, (int) $this->option('test')) : null;
        $simulation = (bool) $this->option('simulation');

        $pdfs = $service->listerPdfs($this->argument('dossier'));
        if ($test) {
            $pdfs = array_slice($pdfs, 0, $test);
        }
        $this->info(count($pdfs) . ' fiche(s) PDF trouvée(s).');
        if (!$pdfs) {
            return self::FAILURE;
        }

        // Références du sheet client (lecture seule) pour retrouver la ligne de chaque fiche
        $references = [];
        if (!$simulation) {
            $references = $this->references = (new GoogleSheetsService())->lireColonneA($famille['onglet_source']);
            $this->info(count($references) . " références lues dans « {$famille['onglet_source']} » (sheet client, lecture seule).");
        }

        // Extraction du texte en local
        $fiches = [];
        $ignorees = [];
        foreach ($pdfs as $i => $chemin) {
            $nom = basename($chemin);
            $this->line(sprintf('  [%d/%d] %s', $i + 1, count($pdfs), $nom));
            if (filesize($chemin) > FicheLotService::TAILLE_MAX_MO * 1024 * 1024) {
                $ignorees[] = [$nom, 'PDF trop lourd (plus de ' . FicheLotService::TAILLE_MAX_MO . ' Mo) : à traiter à la main'];
                continue;
            }
            try {
                $texte = $service->extraireTexte($chemin);
            } catch (\Throwable $e) {
                $ignorees[] = [$nom, 'PDF illisible : ' . $e->getMessage()];
                continue;
            }
            if ($texte === null) {
                $ignorees[] = [$nom, 'PDF sans texte (scan ?) : à traiter à la main'];
                continue;
            }
            [$ligne, $ref] = $service->rapprocher($nom, $references);
            $fiches[sprintf('f%04d', $i + 1)] = [
                'fichier' => $nom,
                'texte' => $texte,
                'ligne_sheet' => $ligne,
                'ref_sheet' => $ref,
            ];
        }
        foreach ($ignorees as [$nom, $raison]) {
            $this->warn("Ignorée : {$nom} — {$raison}");
        }
        if (!$fiches) {
            $this->error('Aucune fiche exploitable.');
            return self::FAILURE;
        }

        $caracteres = array_sum(array_map(fn($f) => mb_strlen($f['texte']), $fiches));
        $estimation = FicheLotService::cout((object) [
            'inputTokens' => (int) ($caracteres / 3.5) + count($fiches) * 2500,
            'outputTokens' => count($fiches) * 1500,
        ], lot: !$test);
        $this->info(sprintf('%d fiche(s) à envoyer. Coût estimé : environ %.3f $.', count($fiches), $estimation));

        if ($simulation) {
            $premiere = reset($fiches);
            $this->line(json_encode($service->parametres($premiere['fichier'], mb_substr($premiere['texte'], 0, 500) . '…'), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
            $this->info('Simulation : rien n\'a été envoyé.');
            return self::SUCCESS;
        }

        $client = new Client(apiKey: config('services.anthropic.key') ?: null);

        return $test ? $this->direct($client, $service, $fiches, $ignorees) : $this->enLot($client, $service, $fiches, $ignorees);
    }

    /** Mode test : une requête par fiche, résultat immédiat. */
    private function direct(Client $client, FicheLotService $service, array $fiches, array $ignorees): int
    {
        $sheet = $this->sheetResultats();
        $famille = $service->famille();
        $sheet->creerOngletSiAbsent($famille['onglet_ia'], $service->entetes());

        $lignes = [];
        $total = 0.0;
        foreach ($fiches as $fiche) {
            $this->line("→ {$fiche['fichier']}");
            try {
                $message = $client->messages->create(...$service->parametres($fiche['fichier'], $fiche['texte']));
                [$donnees, $alertes] = FicheLotService::lireReponse($message);
                $cout = FicheLotService::cout($message->usage, lot: false);
            } catch (\Throwable $e) {
                $detail = $e->getPrevious() ? ' (' . $e->getPrevious()->getMessage() . ')' : '';
                [$donnees, $alertes, $cout] = [null, ['Erreur API : ' . $e->getMessage() . $detail], 0.0];
                if (str_contains($e->getMessage(), 'Connection')) {
                    $this->error('Connexion à Claude impossible' . $detail);
                    $this->error('Arrêt pour ne rien écrire de vide. Voir « Erreur de connexion » dans GUIDE_UTILISATEUR.md.');
                    return self::FAILURE;
                }
            }
            $fiche = $service->completerRapprochement($fiche, $donnees, $this->references);
            $alertes = array_merge($service->alertesRapprochement($fiche), $alertes);
            $total += $cout;
            $lignes[] = $service->ligne($fiche, $donnees, $alertes, $cout);
            $this->line(sprintf('   %s — %.5f $%s', $donnees['nom_woocommerce'] ?? '(pas de résultat)', $cout, $alertes ? ' — ' . implode(' | ', $alertes) : ''));
        }
        foreach ($ignorees as [$nom, $raison]) {
            $lignes[] = $service->ligne(['fichier' => $nom], null, [$raison], 0.0);
        }

        $sheet->ajouterLignes($famille['onglet_ia'], $lignes);
        $csv = $this->sauverCsv("{$service->cleFamille}-test", $service->entetes(), $lignes);
        $this->info(sprintf('Terminé. Coût réel : %.4f $ pour %d fiche(s), soit %.5f $ par fiche.', $total, count($fiches), $total / max(1, count($fiches))));
        $this->info("Résultats : onglet « {$famille['onglet_ia']} » du sheet résultats, et {$csv}");
        return self::SUCCESS;
    }

    /** Mode normal : tout le dossier en un lot (Batch API, moitié prix). */
    private function enLot(Client $client, FicheLotService $service, array $fiches, array $ignorees): int
    {
        $this->sheetResultats(); // vérifie la config avant de payer quoi que ce soit

        $requetes = [];
        foreach ($fiches as $id => $fiche) {
            $requetes[] = ['customID' => $id, 'params' => $service->parametres($fiche['fichier'], $fiche['texte'])];
        }
        $lot = $client->messages->batches->create(requests: $requetes);

        // On garde la correspondance id -> fiche pour la récupération (sans le texte)
        $etat = [
            'lot' => $lot->id,
            'famille' => $service->cleFamille,
            'cree_le' => date('c'),
            'fiches' => array_map(fn($f) => array_diff_key($f, ['texte' => 1]), $fiches),
            'ignorees' => $ignorees,
        ];
        $dossier = storage_path('app/lots');
        @mkdir($dossier, 0775, true);
        file_put_contents("{$dossier}/{$lot->id}.json", json_encode($etat, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->info("Lot envoyé : {$lot->id} ({$lot->processingStatus}).");
        $this->info('Le résultat arrive en général en moins d\'une heure (24 h au maximum).');
        $this->info('Pour le récupérer : php artisan catalogue:recuperer');
        return self::SUCCESS;
    }
}
