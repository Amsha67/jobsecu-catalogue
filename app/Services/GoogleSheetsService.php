<?php

namespace App\Services;

use Google\Auth\Credentials\ServiceAccountCredentials;
use Illuminate\Support\Facades\Http;

class GoogleSheetsService
{
    private string $spreadsheetId;
    private string $accessToken;
    private string $baseUrl = 'https://sheets.googleapis.com/v4/spreadsheets';

    public function __construct(?string $spreadsheetId = null)
    {
        $this->spreadsheetId = $spreadsheetId ?? config('services.google.spreadsheet_id');
        $this->accessToken = $this->getAccessToken();
    }

    private function getAccessToken(): string
    {
        $credentialsPath = storage_path('app/google-credentials.json');
        $credentials = json_decode(file_get_contents($credentialsPath), true);

        // Créer le JWT manuellement
        $now = time();
        $header = base64_encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));

        $claim = base64_encode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => 'https://oauth2.googleapis.com/token',
            'exp' => $now + 3600,
            'iat' => $now,
        ]));

        $toSign = $header . '.' . $claim;
        $signature = '';
        openssl_sign($toSign, $signature, $credentials['private_key'], 'SHA256');
        $jwt = $toSign . '.' . base64_encode($signature);

        // Appel token sans vérification SSL
        $response = Http::withoutVerifying()
            ->asForm()
            ->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

        if ($response->failed()) {
            throw new \Exception('Erreur token Google : ' . $response->body());
        }

        return $response->json()['access_token'];
    }

    public function ajouterLigne(string $onglet, array $valeurs): bool
    {
        $range = urlencode($onglet . '!A:A');
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}:append";

        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->withQueryParameters([
                'valueInputOption' => 'USER_ENTERED',
                'insertDataOption' => 'INSERT_ROWS',
            ])
            ->post($url, [
                'values' => [$valeurs],
            ]);

        return $response->successful();
    }

    public function lireLigne(string $onglet, int $ligne): array
    {
        $range = urlencode($onglet . '!' . $ligne . ':' . $ligne);
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}";

        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);

        return $response->json()['values'][0] ?? [];
    }

    public function lireEntetes(string $onglet): array
    {
        $range = urlencode($onglet . '!1:1');
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}";

        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);

        return $response->json()['values'][0] ?? [];
    }

    public function trouverLigneParSku(string $onglet, string $sku): ?int
    {
        $range = urlencode($onglet . '!A:A');
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}";

        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);

        $valeurs = $response->json()['values'] ?? [];

        foreach ($valeurs as $index => $ligne) {
            $valeur = strtoupper(trim($ligne[0] ?? ''));
            $search = strtoupper(trim($sku));

            // Match exact ou partiel (ex: "X-CLAW PROOF/9XCWH70" contient "9XCWH70")
            if ($valeur === $search || str_contains($valeur, $search)) {
                return $index + 1; // +1 car Google Sheets commence à 1
            }
        }

        return null; // Non trouvé
    }

    public function mettreAJourLigne(string $onglet, int $numeroLigne, array $valeurs): bool
    {
        $sheetId = $this->getSheetId($onglet);
        $requests = [];

        // Mapping colonne index → lettre
        $colonnes = [
            5 => 'F',  // Catégorie
            10 => 'K',  // Fournisseurs
            11 => 'L',  // Genre Femme
            12 => 'M',  // Genre Homme
            13 => 'N',  // Genre Mixte
            14 => 'O',  // Type
            15 => 'P',  // Fermeture
            16 => 'Q',  // Coquille
            17 => 'R',  // Semelle
            18 => 'S',  // Coloris
            19 => 'T',  // Norme
            20 => 'U',  // Option 1
            21 => 'V',  // Option 2
            22 => 'W',  // Option 3
            23 => 'X',  // Option 4
            24 => 'Y',  // Option 5
            25 => 'Z',  // Option 6
            26 => 'AA', // Option 7
            27 => 'AB', // Loi AGEC
            34 => 'AI', // Nom WooCommerce  (index 34)
            35 => 'AJ', // Description      (index 35)
            36 => 'AK', // Alertes          (index 36)
            37 => 'AL', // Pointures        (index 37)
            38 => 'AM', // Poids            (index 38)

        ];

        foreach ($colonnes as $index => $lettre) {
            $valeur = $valeurs[$index] ?? '';

            // Pour la colonne F — écrire uniquement si vide
            if ($lettre === 'F') {
                if (!$this->celluleEstVide($onglet, $numeroLigne, 'F'))
                    continue;
            }

            // Ne pas écraser si Claude n'a rien trouvé
            if ($valeur === '' || $valeur === null)
                continue;

            // Couleur selon présence
            $couleur = ['red' => 0.85, 'green' => 0.95, 'blue' => 0.85]; // vert

            $colNum = $this->lettreVersIndex($lettre);

            // Écriture de la valeur
            $requests[] = [
                'updateCells' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => $numeroLigne - 1,
                        'endRowIndex' => $numeroLigne,
                        'startColumnIndex' => $colNum,
                        'endColumnIndex' => $colNum + 1,
                    ],
                    'rows' => [
                        [
                            'values' => [
                                [
                                    'userEnteredValue' => ['stringValue' => (string) $valeur],
                                    'userEnteredFormat' => [
                                        'backgroundColor' => $couleur,
                                    ],
                                ]
                            ],
                        ]
                    ],
                    'fields' => 'userEnteredValue,userEnteredFormat.backgroundColor',
                ],
            ];
        }

        // Colonnes importantes vides → jaune
        $colonnesObligatoires = [16, 17, 18, 19]; // Coquille, Semelle, Coloris, Norme
        foreach ($colonnesObligatoires as $index) {
            $valeur = $valeurs[$index] ?? '';
            if ($valeur !== '' && $valeur !== null)
                continue;

            $lettre = $colonnes[$index] ?? null;
            if (!$lettre)
                continue;

            $colNum = $this->lettreVersIndex($lettre);
            $requests[] = [
                'updateCells' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => $numeroLigne - 1,
                        'endRowIndex' => $numeroLigne,
                        'startColumnIndex' => $colNum,
                        'endColumnIndex' => $colNum + 1,
                    ],
                    'rows' => [
                        [
                            'values' => [
                                [
                                    'userEnteredFormat' => [
                                        'backgroundColor' => ['red' => 1.0, 'green' => 0.9, 'blue' => 0.0],
                                    ],
                                ]
                            ],
                        ]
                    ],
                    'fields' => 'userEnteredFormat.backgroundColor',
                ],
            ];
        }
        // Alertes → fond orange si présentes
        $alertesValeur = $valeurs[36] ?? '';
        if (!empty($alertesValeur)) {
            $colNum = $this->lettreVersIndex('AK');
            $requests[] = [
                'updateCells' => [
                    'range' => [
                        'sheetId' => $sheetId,
                        'startRowIndex' => $numeroLigne - 1,
                        'endRowIndex' => $numeroLigne,
                        'startColumnIndex' => $colNum,
                        'endColumnIndex' => $colNum + 1,
                    ],
                    'rows' => [
                        [
                            'values' => [
                                [
                                    'userEnteredValue' => ['stringValue' => $alertesValeur],
                                    'userEnteredFormat' => [
                                        'backgroundColor' => ['red' => 1.0, 'green' => 0.7, 'blue' => 0.0],
                                    ],
                                ]
                            ],
                        ]
                    ],
                    'fields' => 'userEnteredValue,userEnteredFormat.backgroundColor',
                ],
            ];
        }

        if (empty($requests))
            return true;

        $urlBatch = "{$this->baseUrl}/{$this->spreadsheetId}:batchUpdate";
        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->post($urlBatch, ['requests' => $requests]);

        return $response->successful();
    }

    private function lettreVersIndex(string $lettre): int
    {
        $lettre = strtoupper($lettre);
        $result = 0;
        for ($i = 0; $i < strlen($lettre); $i++) {
            $result = $result * 26 + (ord($lettre[$i]) - ord('A') + 1);
        }
        return $result - 1; // 0-based
    }

    private function getSheetId(string $onglet): int
    {
        $url = "{$this->baseUrl}/{$this->spreadsheetId}";
        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);

        $sheets = $response->json()['sheets'] ?? [];
        foreach ($sheets as $sheet) {
            if ($sheet['properties']['title'] === $onglet) {
                return $sheet['properties']['sheetId'];
            }
        }
        return 0;
    }
    public function celluleEstVide(string $onglet, int $ligne, string $colonne): bool
    {
        $range = urlencode($onglet . '!' . $colonne . $ligne . ':' . $colonne . $ligne);
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}";
        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);
        $valeurs = $response->json()['values'] ?? [];
        return empty($valeurs);
    }

    public function lireToutesLesLignes(string $onglet): array
    {
        $range = urlencode($onglet . '!A:AK');
        $url = "{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}";

        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get($url);

        $rows = $response->json()['values'] ?? [];
        $headers = array_shift($rows); // Retire la ligne d'en-tête
        $produits = [];

        foreach ($rows as $row) {
            // Ignorer les lignes vides ou titres de section
            if (empty($row[0]))
                continue;

            // Ignorer les titres de section (pas de fournisseur ET pas de famille)
            if (empty($row[4]) && empty($row[10]))
                continue;

            // Ignorer si le SKU contient "EN ISO" (titre de section)
            if (str_contains(strtoupper($row[0] ?? ''), 'EN ISO'))
                continue;

            $produits[] = [
                'sku' => $row[0] ?? '',

                'categorie' => $row[5] ?? '',
                'sous_cat_1' => $row[6] ?? '',
                'sous_cat_2' => $row[7] ?? '',
                'sous_cat_3' => $row[8] ?? '',
                'sous_cat_4' => $row[9] ?? '',
                'fournisseur' => $row[10] ?? '',
                'genre_femme' => $row[11] ?? '',
                'genre_homme' => $row[12] ?? '',
                'genre_mixte' => $row[13] ?? '',
                'type' => $row[14] ?? '',
                'fermeture' => $row[15] ?? '',
                'coquille' => $row[16] ?? '',
                'semelle' => $row[17] ?? '',
                'coloris' => $row[18] ?? '',
                'norme' => $row[19] ?? '',
                'nom_woocommerce' => $row[34] ?? '',
                'description' => $row[35] ?? '',
                'pointures' => $row[37] ?? '', // AL = index 37
                'poids' => $row[38] ?? '',

            ];
        }

        return $produits;
    }

    /** Colonne A d'un onglet : numéro de ligne => valeur (lignes non vides). */
    public function lireColonneA(string $onglet): array
    {
        $range = urlencode($onglet . '!A:A');
        $response = Http::withoutVerifying()
            ->withToken($this->accessToken)
            ->get("{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}");

        if ($response->failed()) {
            throw new \Exception("Lecture de l'onglet {$onglet} impossible : " . $response->body());
        }
        $refs = [];
        foreach ($response->json()['values'] ?? [] as $i => $ligne) {
            $v = trim($ligne[0] ?? '');
            if ($v !== '') {
                $refs[$i + 1] = $v;
            }
        }
        return $refs;
    }

    /** Crée l'onglet avec ses en-têtes s'il n'existe pas encore. */
    public function creerOngletSiAbsent(string $onglet, array $entetes): void
    {
        $sheets = Http::withoutVerifying()->withToken($this->accessToken)
            ->get("{$this->baseUrl}/{$this->spreadsheetId}")->json()['sheets'] ?? [];
        foreach ($sheets as $sheet) {
            if ($sheet['properties']['title'] === $onglet) {
                return;
            }
        }
        $r = Http::withoutVerifying()->withToken($this->accessToken)
            ->post("{$this->baseUrl}/{$this->spreadsheetId}:batchUpdate", [
                'requests' => [['addSheet' => ['properties' => ['title' => $onglet, 'gridProperties' => ['frozenRowCount' => 1]]]]],
            ]);
        if ($r->failed()) {
            throw new \Exception("Création de l'onglet {$onglet} impossible : " . $r->body());
        }
        $this->ajouterLignes($onglet, [$entetes]);
    }

    /** Ajoute plusieurs lignes à la suite (un seul appel). */
    public function ajouterLignes(string $onglet, array $lignes): void
    {
        if (!$lignes) {
            return;
        }
        $range = urlencode($onglet . '!A:A');
        $r = Http::withoutVerifying()->withToken($this->accessToken)
            ->withQueryParameters(['valueInputOption' => 'RAW', 'insertDataOption' => 'INSERT_ROWS'])
            ->post("{$this->baseUrl}/{$this->spreadsheetId}/values/{$range}:append", ['values' => $lignes]);
        if ($r->failed()) {
            throw new \Exception("Écriture dans l'onglet {$onglet} impossible : " . $r->body());
        }
    }

    public function getSpreadsheetId(): string
    {
        return $this->spreadsheetId;
    }
}