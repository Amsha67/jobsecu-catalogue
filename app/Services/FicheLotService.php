<?php

namespace App\Services;

use Smalot\PdfParser\Parser;

/**
 * Prépare les requêtes Claude pour un dossier de fiches PDF et transforme
 * les réponses en lignes pour le sheet résultats.
 *
 * Le texte est extrait en local (smalot/pdfparser) : seul le texte est envoyé,
 * pas le PDF, pour garder un coût très bas.
 */
class FicheLotService
{
    public const MODELE = 'claude-haiku-5-5';

    // Prix Claude Haiku 5.5 en $ par million de jetons (prompts < 100K jetons).
    // L'envoi par lots (Batch API) coûte moitié prix.
    public const PRIX_ENTREE = 0.10;
    public const PRIX_SORTIE = 0.50;

    private const TEXTE_MINIMUM = 150;   // en dessous : PDF scanné ou vide
    public const TAILLE_MAX_MO = 40;     // au-delà : PDF ignoré (trop lourd, en général des images)

    private array $famille;

    public function __construct(public readonly string $cleFamille)
    {
        $famille = config("familles.{$cleFamille}");
        if (!$famille) {
            throw new \InvalidArgumentException(
                "Famille inconnue : {$cleFamille}. Familles disponibles : " . implode(', ', array_keys(config('familles')))
            );
        }
        $this->famille = $famille;
    }

    public function famille(): array
    {
        return $this->famille;
    }

    /** @return string[] chemins absolus des PDF du dossier, triés par nom */
    public function listerPdfs(string $dossier): array
    {
        if (!is_dir($dossier)) {
            throw new \InvalidArgumentException("Dossier introuvable : {$dossier}");
        }
        $fichiers = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($dossier, \FilesystemIterator::SKIP_DOTS)) as $f) {
            if ($f->isFile() && strtolower($f->getExtension()) === 'pdf') {
                $fichiers[] = $f->getPathname();
            }
        }
        sort($fichiers, SORT_NATURAL | SORT_FLAG_CASE);
        return $fichiers;
    }

    /** Retourne le texte du PDF, ou null si le PDF n'a pas de texte exploitable (scan). */
    public function extraireTexte(string $chemin): ?string
    {
        $config = new \Smalot\PdfParser\Config();
        $config->setRetainImageContent(false);   // on ne garde pas les images : seul le texte compte
        $parser = new Parser([], $config);
        $document = $parser->parseFile($chemin);
        $texte = $document->getText();
        unset($document, $parser);
        gc_collect_cycles();
        $texte = mb_convert_encoding($texte, 'UTF-8', 'UTF-8');
        $texte = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $texte);
        $texte = preg_replace("/[ \t]+/u", ' ', $texte);
        $texte = trim(preg_replace("/\n{3,}/u", "\n\n", $texte));

        return mb_strlen($texte) < self::TEXTE_MINIMUM ? null : $texte;
    }

    /**
     * Rapproche un fichier PDF d'une référence de l'onglet source.
     *
     * @param array<int, string> $references numéro de ligne => référence (colonne A)
     * @return array{0: ?int, 1: ?string} [ligne, référence]
     */
    public function rapprocher(string $candidat, array $references): array
    {
        $cible = self::normaliser($candidat);
        if ($cible === '') {
            return [null, null];
        }
        // 1) égalité exacte
        foreach ($references as $ligne => $ref) {
            if (self::normaliser($ref) === $cible) {
                return [$ligne, $ref];
            }
        }
        // 2) une référence du sheet contenue dans le nom (ou l'inverse), la plus longue gagne
        $meilleur = [null, null, 0];
        foreach ($references as $ligne => $ref) {
            $n = self::normaliser($ref);
            if (strlen($n) < 4) {
                continue;
            }
            if ((str_contains($cible, $n) || str_contains($n, $cible)) && strlen($n) > $meilleur[2]) {
                $meilleur = [$ligne, $ref, strlen($n)];
            }
        }
        if ($meilleur[0]) {
            return [$meilleur[0], $meilleur[1]];
        }
        // 3) références groupées (ex. « 4556-4557-4558 », « NYM713PU/NYM713PUB ») : un des morceaux
        foreach ($references as $ligne => $ref) {
            foreach (preg_split('/[\s\/\-]+/', $ref) as $morceau) {
                $n = self::normaliser($morceau);
                if (strlen($n) >= 4 && str_contains($cible, $n)) {
                    return [$ligne, $ref];
                }
            }
        }
        return [null, null];
    }

    /** Si le nom du fichier n'a rien donné, essaie avec la référence lue par Claude. */
    public function completerRapprochement(array $fiche, ?array $donnees, array $references): array
    {
        if (empty($fiche['ligne_sheet']) && !empty($donnees['reference'])) {
            [$fiche['ligne_sheet'], $fiche['ref_sheet']] = $this->rapprocher($donnees['reference'], $references);
        }
        return $fiche;
    }

    public function alertesRapprochement(array $fiche): array
    {
        return empty($fiche['ligne_sheet'])
            ? ['Référence non trouvée dans le sheet client : à rattacher à la main']
            : [];
    }

    public static function normaliser(string $s): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper(pathinfo($s, PATHINFO_FILENAME) ?: $s));
    }

    /** Paramètres d'une requête Messages (utilisés en direct et dans un lot). */
    public function parametres(string $nomFichier, string $texte): array
    {
        return [
            'model' => self::MODELE,
            'maxTokens' => 8000,
            'system' => [
                ['type' => 'text', 'text' => $this->consignesSysteme(), 'cacheControl' => ['type' => 'ephemeral']],
            ],
            'messages' => [[
                'role' => 'user',
                'content' => "Nom du fichier : {$nomFichier}\n\n<fiche_technique>\n{$texte}\n</fiche_technique>",
            ]],
            'outputConfig' => [
                'effort' => 'low',
                'format' => ['type' => 'json_schema', 'schema' => $this->schema()],
            ],
        ];
    }

    private function consignesSysteme(): string
    {
        $f = $this->famille;
        return <<<TXT
Tu es un expert EPI (Équipements de Protection Individuelle) qui prépare le catalogue en ligne de Jobsecu, distributeur d'EPI.
On te donne le texte extrait d'une fiche technique fournisseur. Remplis la fiche produit au format JSON demandé.

Règles générales :
- N'invente rien. Si une information n'est pas dans la fiche, laisse le champ vide ("" ou liste vide) et ajoute une alerte courte.
- Pour les champs à valeurs imposées, choisis uniquement parmi les valeurs proposées, en reprenant l'écriture exacte.
- "reference" : la référence fournisseur principale du produit (sans suffixe de taille), telle qu'écrite sur la fiche.
- "nom_woocommerce" : format exact "NOM_MODELE // NORMES PRINCIPALES // FOURNISSEUR", ex. "PHD133PU // EN388 4131X // Singer".
- "description" : texte commercial HTML de 80 à 100 mots, en français, avec <p> et <strong> : points forts, normes traduites en bénéfices, métiers conseillés.
- "normes_autres" : normes présentes dans la fiche mais absentes de la liste proposée.
- "alertes" : phrases courtes sur ce qui manque, ce qui est douteux, ou si la fiche ne correspond pas à la famille.

{$f['consignes']}
TXT;
    }

    public function schema(): array
    {
        $props = [
            'reference' => ['type' => 'string'],
            'nom_modele' => ['type' => 'string'],
            'fournisseur' => ['type' => 'string'],
            'nom_woocommerce' => ['type' => 'string'],
            'description' => ['type' => 'string'],
            'normes_autres' => ['type' => 'array', 'items' => ['type' => 'string']],
            'niveaux_performance' => ['type' => 'string'],
            'alertes' => ['type' => 'array', 'items' => ['type' => 'string']],
        ];
        foreach ($this->famille['champs'] as $cle => [$libelle, $multiple, $valeurs]) {
            if ($valeurs === null) {
                // champ libre
                $props[$cle] = $multiple ? ['type' => 'array', 'items' => ['type' => 'string']] : ['type' => 'string'];
            } else {
                $props[$cle] = $multiple
                    ? ['type' => 'array', 'items' => ['type' => 'string', 'enum' => $valeurs]]
                    : ['type' => 'string', 'enum' => array_merge([''], $valeurs)];
            }
        }
        return [
            'type' => 'object',
            'properties' => $props,
            'required' => array_keys($props),
            'additionalProperties' => false,
        ];
    }

    /** En-têtes de l'onglet résultats. */
    public function entetes(): array
    {
        $champs = array_map(fn($c) => $c[0], $this->famille['champs']);
        return array_merge(
            ['Référence sheet client', 'Ligne sheet client', 'Fichier PDF', 'Référence fiche', 'Nom modèle', 'Fournisseur', 'Nom WooCommerce', 'Description'],
            array_values($champs),
            ['Niveaux de performance', 'Autres normes', 'Alertes', 'Coût ($)', 'Traité le'],
        );
    }

    /**
     * Construit une ligne de l'onglet résultats.
     *
     * @param array|null $donnees JSON renvoyé par Claude (null si échec)
     * @param string[] $alertes alertes ajoutées par l'outil
     */
    public function ligne(array $info, ?array $donnees, array $alertes, float $cout): array
    {
        $d = $donnees ?? [];
        $joindre = fn($v) => is_array($v) ? implode(', ', array_filter($v)) : (string) ($v ?? '');

        $ligne = [
            $info['ref_sheet'] ?? '',
            $info['ligne_sheet'] ?? '',
            $info['fichier'] ?? '',
            $d['reference'] ?? '',
            $d['nom_modele'] ?? '',
            $d['fournisseur'] ?? '',
            $d['nom_woocommerce'] ?? '',
            $d['description'] ?? '',
        ];
        foreach (array_keys($this->famille['champs']) as $cle) {
            $ligne[] = $joindre($d[$cle] ?? '');
        }
        $ligne[] = $d['niveaux_performance'] ?? '';
        $ligne[] = $joindre($d['normes_autres'] ?? []);
        $ligne[] = implode(' | ', array_filter(array_merge($alertes, $d['alertes'] ?? [])));
        $ligne[] = number_format($cout, 5, ',', '');
        $ligne[] = date('d/m/Y H:i');
        return $ligne;
    }

    /** Coût en $ d'une réponse, d'après l'usage renvoyé par l'API. */
    public static function cout(object $usage, bool $lot): float
    {
        $entree = ($usage->inputTokens ?? 0)
            + ($usage->cacheCreationInputTokens ?? 0) * 1.25
            + ($usage->cacheReadInputTokens ?? 0) * 0.1;
        $cout = ($entree * self::PRIX_ENTREE + ($usage->outputTokens ?? 0) * self::PRIX_SORTIE) / 1_000_000;
        return $lot ? $cout / 2 : $cout;
    }

    /**
     * Lit le JSON de la réponse. Renvoie [données|null, alertes].
     */
    public static function lireReponse(object $message): array
    {
        if (($message->stopReason ?? null) === 'refusal') {
            return [null, ['Claude a refusé de traiter cette fiche']];
        }
        if (($message->stopReason ?? null) === 'max_tokens') {
            return [null, ['Réponse coupée (max_tokens)']];
        }
        foreach ($message->content as $bloc) {
            if ($bloc->type === 'text') {
                $donnees = json_decode($bloc->text, true);
                return is_array($donnees) ? [$donnees, []] : [null, ['Réponse illisible (JSON invalide)']];
            }
        }
        return [null, ['Réponse vide']];
    }
}
