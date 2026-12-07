<?php

/*
|--------------------------------------------------------------------------
| Familles traitées par lots (commande catalogue:envoyer / catalogue:recuperer)
|--------------------------------------------------------------------------
|
| Pour chaque famille :
|  - onglet_source : onglet ARTICLES du sheet client (LECTURE SEULE, sert à
|    retrouver la ligne de chaque référence).
|  - onglet_ia     : onglet créé dans le sheet résultats (GOOGLE_SPREADSHEET_ID_IA).
|  - consignes     : ce que Claude doit savoir sur la famille.
|  - champs        : clé => [libellé de colonne, multiple (liste) ?, valeurs autorisées]
|    Les valeurs autorisées reprennent l'onglet « <FAMILLE> CATEGORIES ET FILTRES ».
|    Une valeur vide ("" ou liste vide) veut dire : pas trouvé dans la fiche.
|
*/

$metiers = [
    'Agriculteur', 'Carreleur', 'Agro-alimentaire', 'Chauffagiste', 'Cariste, Logisticien', 'Chimie',
    'Couvreur, Charpentier', 'Cuisine, Restauration', 'Désamianteur', 'Garagiste', 'Grand froid',
    'Hopital, Médical', 'Hôtellerie, Restauration', 'Egoutier, Assainissement', 'Electricien', 'Enrobé',
    'Espaces verts', 'Industrie', 'Laboratoire', 'Maçon', 'Menuisier', 'Peintre, Plaquiste', 'Plombier',
    'Soudeur, Meuleur', 'Travaux publics, Terrassier', 'Transporteur routier', 'Viticulteur',
];

$coloris = [
    'Beige', 'Blanc', 'Bleu', 'Gris', 'HV jaune', 'HV orange', 'HV rouge', 'Jaune', 'Marron', 'Mélange, Motifs',
    'Noir', 'Orange', 'Rose', 'Rouge', 'Vert', 'Violet',
];

return [

    'mains' => [
        'famille' => 'Mains',
        'onglet_source' => 'MAINS ARTICLES',
        'onglet_ia' => 'MAINS',
        'consignes' => <<<TXT
Famille : gants de protection et manchettes (EPI des mains).
- Les normes sont essentielles : relève toutes celles de la fiche. Pour EN388, EN407, EN511, EN374, recopie aussi les niveaux de performance dans "niveaux_performance" (ex. "EN388:2016 4X42C", "EN374-1 Type B (JKL)").
- "sous_categorie" = niveau de coupure ISO 13997 (lettre B à F du marquage EN388:2016). Laisse vide si le gant n'est pas anti-coupure.
- "tailles" : toutes les tailles disponibles, au format de la liste (ex. "8 (M)").
- "conditionnement" : comment le gant est vendu (paire, sachet de 10, boîte de 100...).
TXT,
        'champs' => [
            'categorie' => ['Catégorie', false, [
                'Gants contact alimentaire', 'Gants cuir', 'Gants électricien', 'Gants léger, travail de précision',
                'Gants manutention lourde', 'Gants protection chaleur, soudeur', 'Gants protection chimique',
                'Gants protection coupure', 'Gants protection froid', 'Gants protection piqûres', 'Gants PVC',
                'Gants usage unique', 'Manchettes',
            ]],
            'sous_categorie' => ['Sous-catégorie (niveau coupure)', false, ['Niveau B', 'Niveau C', 'Niveau D', 'Niveau E', 'Niveau F']],
            'protection' => ['Protection', true, [
                'Abrasion', 'Coupure', 'Déchirure', 'Perforation', 'Chaleur de contact', 'Chaleur convective',
                'Chaleur rayonnante', 'Métal en fusion', 'Froid', 'Produits chimiques', 'Virus, Bactéries',
                'Électricité', 'Antistatique', 'Arc électrique', 'Vibrations',
            ]],
            'matiere' => ['Matière', true, [
                'Nitrile', 'Latex', 'Vinyle', 'Polyuréthane', 'PVC', 'Néoprène', 'Butyle', 'Caoutchouc naturel',
                'Kevlar', 'Coton', 'Cuir fleur', 'Cuir croûte', 'Polyester', 'Nylon', 'Spandex', 'Acrylique',
            ]],
            'normes' => ['Normes', true, [
                'EN388 : Protection contre les risques mécaniques',
                'EN407 : Protection contre les risques thermiques et la chaleur.',
                "EN511 : Protection contre le froid convectif, le froid de contact et l'humidité.",
                'EN 21420 : ergonomie, confort, innocuité et marquage des gants.',
                'EN374-1 Type A : Protection élevée contre au moins 6 produits chimiques.',
                'EN374-1 Type B : Protection contre au moins 3 produits chimiques.',
                'EN374-1 Type C : Protection contre au moins 1 produit chimique.',
                'EN374-5 : Protection contre les micro-organismes (bactéries, champignons et virus selon le marquage).',
                'EN12477 Type A : Gants de soudage offrant une protection maximale contre la chaleur.',
                'EN12477 Type B : Gants de soudage privilégiant la dextérité tout en protégeant de la chaleur.',
                'EN16350 : Protection contre les décharges électrostatiques (ESD) en zone ATEX.',
                'EN60903 : Gants isolants pour travaux sous tension électrique.',
                'EN421 : Protection contre les rayonnements ionisants et la contamination radioactive.',
                'EN1082-1 : Protection contre les coupures par couteaux à main (gants cotte de mailles).',
                'EN 1186 : Gants conformes au contact alimentaire.',
            ]],
            'enduction' => ['Enduction', false, [
                'Paume enduite', '3/4 enduit', 'Enduction totale', 'Sans enduction', 'Nitrile lisse', 'Nitrile sablé',
                'Mousse nitrile', 'Latex crêpé', 'Latex lisse', 'PU',
            ]],
            'usage' => ['Usage', false, ['Usage unique', 'Réutilisable']],
            'epaisseur' => ['Épaisseur', false, ['Ultra fin', 'Fin', 'Standard', 'Épais']],
            'longueur' => ['Longueur', false, ['Courte', 'Standard', 'Longue', 'Manchette longue']],
            'ecran_tactile' => ['Compatible écran tactile', false, ['Oui', 'Non']],
            'etancheite' => ['Étanchéité', true, ['Imperméable', 'Déperlant', 'Respirant']],
            'tailles' => ['Tailles', true, ['6 (XS)', '7 (S)', '8 (M)', '9 (L)', '10 (XL)', '11 (XXL)', '12 (3XL)']],
            'conditionnement' => ['Conditionnement', false, [
                "A l'unité", 'Boîte ou sachet de 10', 'Boîte ou sachet de 20', 'Boîte ou sachet de 50',
                'Boîte ou sachet de 100', 'Carton',
            ]],
            'coloris' => ['Coloris', true, [
                'Beige', 'Gris', 'Blanc', 'Jaune', 'Bleu', 'Marron', 'Mélange, Motifs', 'Noir', 'Violet', 'HV jaune',
                'HV orange', 'HV rouge', 'Orange', 'Rose', 'Rouge', 'Vert',
            ]],
            'loi_agec' => ['Loi Agec (matières recyclées)', false, ['Oui', 'Non']],
            'usage_principal' => ['Usage principal', true, [
                'Agriculture', 'Agroalimentaire', 'BTP', 'Désamiantage', 'Fumées', 'Gaz et vapeurs', 'Industrie',
                'Multi-usages', 'Nettoyage industriel', 'Particules fines', 'Peinture', 'Ponçage / Meulage',
                'Poussières', 'Produits chimiques', 'Santé', 'Soudure',
            ]],
            'metiers' => ['Métiers', true, $metiers],
        ],
    ],

    'tete' => [
        'famille' => 'Tête',
        'onglet_source' => 'TÊTE ARTICLES',
        'onglet_ia' => 'TETE',
        'consignes' => <<<TXT
Famille : protection de la tête (casques de chantier, casquettes anti-heurt, visières, accessoires de casque, bonnets, cagoules, charlottes).
- "categorie" : "Produits EPI" si le produit est certifié EPI (casque EN397, visière EN166...), sinon "Produits non EPI".
- "normes" : toutes les normes de la fiche présentes dans la liste ; les autres vont dans "normes_autres".
- "duree_vie" : durée de vie annoncée par le fabricant, si elle est écrite.
- "attenuation_db" : seulement pour les kits avec antibruit (SNR en dB, ex. "30"), sinon vide.
TXT,
        'champs' => [
            'categorie' => ['Catégorie', false, ['Produits EPI', 'Produits non EPI']],
            'sous_categorie' => ['Sous-catégorie', false, [
                'Casques de chantier', 'Casques nacelle, monteur', 'Casques spécifiques', 'Acessoires casques',
                'Casquette anti-heurt', 'Casquette', 'Bonnets, Cagoules',
            ]],
            'normes' => ['Normes', true, [
                "EN12492 : Casques d'alpinistes", 'EN14052 : Casques haute performance',
                'EN16321-1 : Protection des yeux et du visage à usage professionnel, 1 exigences générales',
                'EN16321-2 :  Protection des yeux et du visage à usage professionnel, 2 protecteurs pour le soudage',
                'EN16321-3 :  Protection des yeux et du visage à usage professionnel, 3 protecteurs grillagés',
                'EN166 : Protection des yeux ( visière )', 'EN170 : Filtration ultraviolet',
                "EN1731 : Protection individuelle de l'oeil", 'EN342 : Protection contre le froid',
                'EN352-3 : Serre tête sur casque', 'EN397 : Casque de protection',
                'EN50365 : Casques électriquement isolants', 'EN812 : Casquettes anti-heurt',
            ]],
            'coloris' => ['Coloris', true, $coloris],
            'attenuation_db' => ['Nombre de dB', false, null],
            'duree_vie' => ['Durée de vie', false, ['Usage unique', '6 mois', '1 à 3ans', '3 à 5ans', '5 à 10ans']],
            'options' => ['Options', true, [
                'Casque Non ventilé', 'Casque Ventilé', 'Casque/casquette Réglable', 'Visière Fumée',
                'Visière Grillagée', 'Visière Transparente',
            ]],
            'matiere' => ['Matière', true, [
                'ABS : Acrylonitrile Butadiène Styrène', 'Coton', 'Polyamide', 'Polycarbonate', 'Polyester',
                'Polyéthylène', 'Polypropylène',
            ]],
            'loi_agec' => ['Loi Agec', false, ['Oui', 'Non']],
            'metiers' => ['Métiers', true, $metiers],
        ],
    ],

    'auditive' => [
        'famille' => 'Auditive',
        'onglet_source' => 'AUDITIVE ARTICLES',
        'onglet_ia' => 'AUDITIVE',
        'consignes' => <<<TXT
Famille : protection auditive (bouchons d'oreilles, arceaux, bouchons moulés, casques antibruit, casques électroniques).
- "snr" : tranche d'atténuation d'après la valeur SNR de la fiche (ex. SNR 33 dB -> "31 à 34dB"). Recopie la valeur exacte (SNR et H/M/L) dans "niveaux_performance".
- "categorie" : "Protection active" pour les modèles électroniques (atténuation dépendante du niveau, radio, Bluetooth...), sinon "Protection passive".
- "conditionnement" : à indiquer dans "niveaux_performance" s'il est écrit (ex. "boîte de 200 paires").
TXT,
        'champs' => [
            'categorie' => ['Catégorie', false, ['Protection passive', 'Protection active']],
            'sous_categorie' => ['Sous-catégorie', false, ['Casques antibruit', "Bouchons d'oreilles, Arceaux", 'Bouchons moulés', 'Casque électronique']],
            'type' => ['Type', false, [
                'Bouchon jetable', 'Bouchon réutilisable/lavable', 'Bouchon avec cordon', 'Bouchon avec arceau',
                'Bouchon moulé', "Kit d'entretien bouchon moulé", 'Casque antibruit', 'Casque antibruit électronique',
                'Coquille antibruit pour casque de chantier',
            ]],
            'snr' => ['SNR', false, ['>20dB', '20 à 30dB', '31 à 34dB', '35dB et +']],
            'normes' => ['Normes', true, [
                'EN 352-1 : Coquilles antibruit (serre-tête)', "EN 352-2 : Bouchons d'oreilles",
                'EN 352-3 : Coquilles antibruit montées sur casque de protection',
                'EN 352-4 : Coquilles antibruit à atténuation dépendante du niveau',
                'EN 352-5 : Coquilles antibruit à réduction active du bruit (ANC)',
                'EN 352-6 : Coquilles antibruit avec entrée audio électrique',
                "EN 352-7 : Bouchons d'oreilles à atténuation dépendante du niveau",
                'EN 352-8 : Coquilles antibruit audio de divertissement',
                "EN 352-9 : Bouchons d'oreilles avec entrée audio électrique",
                "EN 352-10 : Bouchons d'oreilles à atténuation dépendante du niveau avec entrée audio électrique",
            ]],
            'matiere' => ['Matières', true, [
                'ABS', 'Élastomère', 'Mousse polyuréthane (PU)', 'Polycarbonate (PC)', 'PVC souple', 'Silicone',
                'TPE (Élastomère thermoplastique)',
            ]],
            'loi_agec' => ['Loi Agec', false, ['Oui', 'Non']],
            'metiers' => ['Métiers', true, $metiers],
        ],
    ],

    'pieds' => [
        'famille' => 'Pieds',
        'onglet_source' => 'PIEDS ARTICLES',
        'onglet_ia' => 'PIEDS',
        'consignes' => <<<TXT
Famille : chaussures et bottes de sécurité ou de travail, sur-chaussures, accessoires chaussures.
- "marquage" : la catégorie de protection principale (S1PS, S3S, O2...), choisie dans la liste.
- "options" : les symboles additionnels de la norme (SR, FO, CI, HRO, ESD...), choisis dans la liste.
- "pointures" : plage exacte de la fiche dans "pointures_detail" (ex. "36-47"), et les tranches correspondantes dans "pointures".
- "poids" : tranche, et valeur exacte avec la pointure de référence dans "niveaux_performance" (ex. "580 g en 42").
- "nom_woocommerce" : format "NOM_MODELE // MARQUAGE ET OPTIONS // FOURNISSEUR", ex. "BREEZE // S1PL SC SR HRO // S24".
TXT,
        'champs' => [
            'categorie' => ['Catégorie', false, [
                'Chaussures de sécurité EN ISO 20345:2022', 'Chaussures de travail (non sécurité) EN ISO 20347:2022',
                'Bottes, Cuissardes, Waders', 'Sur-chaussures, Système antiglisse', 'Acessoires chaussures',
                "Produits d'entretien et d'hygiène",
            ]],
            'sous_categories' => ['Sous-catégories', true, [
                'Chaussures intérieur et milieux secs', 'Chaussures extérieur', 'Chaussures femme',
                'Chaussures anti-coupures (scie de chaîne)', 'Chaussures basket', 'Chaussures cuisine et agro-alimentaire',
                'Chaussures électriciens', 'Chaussures grandes tailles 48 et +', 'Chaussures mileux chimiques',
                'Chaussures pour le chaud', 'Chaussures pour le froid', 'Bottes de sécurité', 'Bottes de travail',
            ]],
            'genre' => ['Genre', true, ['Femme', 'Homme', 'Mixte']],
            'type' => ['Type', false, ['Basse', 'Haute', 'Mocassin', 'Sabot', 'Botte', 'Cuissarde', 'Waders']],
            'fermeture' => ['Fermeture', false, ['Lacets', 'Système BOA', 'Velcros']],
            'pointures' => ['Pointures', true, ['35 à 38', '39 à 46', '47 et +']],
            'pointures_detail' => ['Pointures (détail)', false, null],
            'poids' => ['Poids', false, ['Moins de 500gr', 'De 500 à 600gr', 'Plus de 600gr']],
            'environnement' => ['Environnement', true, ['Sec', 'Humide', 'Froid', 'Chaud', 'Coupure', 'Chimique']],
            'coquille' => ['Coquille de sécurité', false, ['Acier', 'Aluminium', 'Carbone', 'Carbone/fibre de verre', 'Composite', 'Fibres de verre']],
            'semelle' => ['Semelle anti-perforation', false, ['Acier', 'Composite textile', 'Inox', 'Micro filaments light']],
            'coloris' => ['Coloris', true, $coloris],
            'marquage' => ['Marquage normatif', false, [
                "O1 : Exigences de base + talon absorbeur d'énergie (usage intérieur sec)",
                "O2 : O1 + tige résistante à la pénétration et à l'absorption d'eau",
                'O3 : O2 + semelle anti-perforation + semelle à crampons', 'O3L : O2 + anti-perforation PL + semelle à crampons',
                'O3S : O2 + anti-perforation PS + semelle à crampons', 'O4 : Chaussure polymère ou caoutchouc moulée, imperméable',
                'O5 : O4 + anti-perforation + semelle à crampons', 'O5L : O4 + anti-perforation PL + semelle à crampons',
                'O5S : O4 + anti-perforation PS + semelle à crampons', 'O6 : O2 + WR (imperméabilité totale)',
                'O7 : O6 + anti-perforation + semelle à crampons', 'O7L : O6 + anti-perforation PL + semelle à crampons',
                'O7S : O6 + anti-perforation PS + semelle à crampons',
                "S1: Embout 200 J + talon absorbeur d'énergie (milieu sec)", 'S1P : S1 + semelle anti-perforation métallique',
                'S1PL : S1 + anti-perforation PL', 'S1PS : S1 + anti-perforation PS',
                "S2 : S1 + résistance à la pénétration et à l'absorption d'eau",
                'S3 : S2 + anti-perforation + semelle à crampons', 'S3L : S2 + anti-perforation PL + semelle à crampons',
                'S3S : S2 + anti-perforation PS + semelle à crampons',
                'S4 : Chaussure polymère ou caoutchouc moulée avec embout, imperméable',
                'S5 : S4 + anti-perforation + semelle à crampons', 'S5L : S4 + anti-perforation PL + semelle à crampons',
                'S5S : S4 + anti-perforation PS + semelle à crampons', 'S6 : S2 + WR (imperméabilité totale de la chaussure)',
                'S7 : S6 + anti-perforation + semelle à crampons', 'S7L : S6 + anti-perforation PL + semelle à crampons',
                'S7S : S6 + anti-perforation PS + semelle à crampons',
            ]],
            'options' => ['Options additionnelles', true, [
                'A : Antistatisme', 'AN : Protection des malléoles', 'CI : Isolation du semelage (froid)',
                'CR : Résistance à la coupure', 'C : Chaussures conductrices', "E : Absorption énergie du talon",
                'ESD : Décharge électrostatique', 'FO : Résistance aux hydrocarbures', 'HI : Isolation du semelage (chaud)',
                "HRO : Résistance  à la chaleur de la semelle d'usure", 'LG : Système de grip talon décroché',
                'M : Protection des métatarses', 'P : Résistance à la perforation plaque métal',
                'PL : Résistance à la perforation plaque composite avec points 4.5mm',
                'PS : Résistance à la perforation plaque composite avec points 3mm',
                "SC : Résistance à l'abrasion des pare-pierres", 'SR : Résistance aux glissements (sol céramique + huile)',
                "WPA : Résistance à l'eau matériaux de la tige", "WR : Résistance à l'eau chaussure entière",
            ]],
            'loi_agec' => ['Loi Agec', false, ['Oui', 'Non']],
            'semelle_ortho' => ['Compatible semelle orthopédique', false, ['Oui', 'Non']],
            'usage_principal' => ['Usage principal', true, [
                'Intérieur', 'Extérieur', 'Chantier', 'Industrie', 'Agroalimentaire', 'Cuisine', 'Logistique',
                'Électricité', 'Espaces verts', 'Laboratoire',
            ]],
            'metiers' => ['Métiers', true, $metiers],
        ],
    ],

];
