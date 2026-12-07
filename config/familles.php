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
            'metiers' => ['Métiers', true, [
                'Agriculteur', 'Carreleur', 'Agro-alimentaire', 'Chauffagiste', 'Cariste, Logisticien',
                'Couvreur, Charpentier', 'Cuisine, Restauration', 'Désamianteur', 'Garagiste', 'Grand froid',
                'Hopital, Médical', 'Hôtellerie, Restauration', 'Egoutier, Assainissement', 'Electricien', 'Enrobé',
                'Espaces verts', 'Industrie', 'Laboratoire', 'Maçon', 'Menuisier', 'Peintre, Plaquiste', 'Plombier',
                'Soudeur, Meuleur', 'Travaux publics, Terrassier', 'Transporteur routier', 'Viticulteur',
            ]],
        ],
    ],

];
