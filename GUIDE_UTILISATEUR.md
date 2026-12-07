# Guide utilisateur — Jobsecu Catalogue EPI

## Qu'est-ce que cette application ?

Cette application vous permet d'importer automatiquement des fiches techniques PDF de vos produits dans un catalogue Google Sheets, puis de générer un fichier CSV prêt à importer dans WooCommerce.

**Sans l'application :** 15 minutes de saisie manuelle par produit
**Avec l'application :** 2-3 minutes par produit (vérification uniquement)

---

## Avant de commencer

Vous aurez besoin de :
- Une clé API Anthropic (Claude) — voir section "Obtenir une clé API"
- L'application installée et lancée par votre prestataire

---

## Obtenir une clé API Claude

1. Rendez-vous sur [console.anthropic.com](https://console.anthropic.com)
2. Créez un compte ou connectez-vous
3. Allez dans **API Keys** → **Create Key**
4. Copiez la clé (commence par `sk-ant-...`)
5. Transmettez-la à votre prestataire pour configuration

**Coût par fichier** --> 0.01€
**Coût estimé :** ~0,20€ pour traiter 190 fiches produits

---

## Utilisation pas à pas

### Étape 1 — Choisir la famille de produits

Dans le menu déroulant en haut, sélectionnez l'onglet correspondant à vos produits :

- Produits Pieds
- Produits Têtes
- Produits Mains
- etc.

### Étape 2 — Déposer les fiches PDF

Glissez vos fichiers PDF dans la zone pointillée, ou cliquez dessus pour les sélectionner.

✅ Vous pouvez déposer **plusieurs PDFs en même temps**
✅ Les fiches doivent être des **PDFs lisibles** (pas des scans)

### Étape 3 — Lancer l'import

Cliquez sur **"Lancer l'import"**. Une barre de progression s'affiche.

Pour chaque produit vous verrez :
- ✅ **Mis à jour** — les données ont été ajoutées dans le Sheet
- ➕ **Ajouté** — nouveau produit ajouté en bas du Sheet
- ❌ **Erreur** — problème avec ce PDF (voir le message)

### Étape 4 — Vérifier dans Google Sheets

Ouvrez votre Google Sheet. Vous verrez les colonnes colorées :

| Couleur | Signification |
|---|---|
| 🟢 Vert | Donnée trouvée et remplie automatiquement |
| 🟡 Jaune | Donnée manquante — à compléter manuellement |
| 🟠 Orange | Alerte — vérification recommandée |

**Vérifiez notamment :**
- Les cellules jaunes (données non trouvées dans le PDF)
- La colonne **Alertes** (AK) pour les messages importants
- Le **Type** (Haute/Basse) — parfois mal détecté

### Étape 5 — Compléter votre catalogue

Pour chaque produit, complétez les colonnes que l'application ne peut pas remplir automatiquement :

**Colonnes à compléter par vous :**
- **Sous-catégories** (G, H, I, J) — ex: "Chaussures extérieur", "Chaussures femme"
- **Métiers** (AC à AH) — ex: "BTP", "Logistique"
- **Images** (B) — nom du fichier image

### Étape 6 — Exporter le CSV WooCommerce

Une fois votre catalogue complet et vérifié, cliquez sur **"Exporter CSV WooCommerce"**.

Un fichier `jobsecu-produits-pieds.csv` se télécharge automatiquement.

### Étape 7 — Importer dans WordPress

1. Dans WordPress, allez dans **WooCommerce → Produits → Importer**
2. Chargez le fichier CSV téléchargé
3. Vérifiez le mapping des colonnes
4. Lancez l'import

---

## Questions fréquentes

**Q : Un produit n'a pas été trouvé dans le Sheet ?**
Il a été ajouté en bas du Sheet. Vérifiez les dernières lignes et déplacez-le à la bonne position si nécessaire.

**Q : Le type Haute/Basse est incorrect ?**
Corrigez-le directement dans le Sheet avant d'exporter le CSV.

**Q : La norme est marquée en alerte ?**
Certaines normes spéciales (ex: EN ISO 20349 pour soudeurs) ne sont pas dans la liste standard. Vérifiez et ajustez si nécessaire.

**Q : Puis-je retraiter un PDF déjà importé ?**
Oui — l'application met à jour les données sans écraser ce que vous avez rempli manuellement.

**Q : Combien de PDFs puis-je traiter à la fois ?**
Autant que vous voulez — l'application les traite un par un automatiquement. 20 PDFs prennent environ 2-3 minutes.

---

## Traitement par lots (toutes les fiches d'un dossier)

Pour remplir une famille entière sans déposer les PDF 5 par 5. Le texte des PDF est extrait sur ton PC, seul le texte est envoyé à Claude (modèle Haiku 5.5). Les résultats vont dans un **sheet séparé** : le sheet du client est seulement lu, jamais modifié.

### Une seule fois : préparer
1. `composer install` (installe le SDK Anthropic ajouté au projet).
2. Dans `.env`, ajouter l'identifiant du sheet résultats (la partie entre `/d/` et `/edit` de son lien) :
   `GOOGLE_SPREADSHEET_ID_IA=...`
   Il doit être différent de `GOOGLE_SPREADSHEET_ID` (le sheet client) : l'outil refuse sinon.
3. Partager le sheet résultats en « Éditeur » avec l'adresse `client_email` de `storage/app/google-credentials.json`.

Familles prêtes : `mains`, `tete`, `auditive`, `pieds` (onglets résultats MAINS, TETE, AUDITIVE, PIEDS).

### Tester sur 10 fiches (résultat immédiat)
```
php artisan catalogue:envoyer mains "C:\chemin\vers\Fiches\Mains" --test=10
```
L'outil affiche chaque produit et le **coût réel**. Il crée l'onglet « MAINS » dans le sheet résultats.
Option `--simulation` : montre ce qui serait envoyé, sans rien payer.

### Traiter tout le dossier (moitié prix)
```
php artisan catalogue:envoyer mains "C:\chemin\vers\Fiches\Mains"
```
Le dossier part en un seul lot. Le résultat arrive en général en moins d'une heure (24 h au maximum). Ensuite :
```
php artisan catalogue:recuperer
```
Si le lot n'est pas fini, la commande le dit : la relancer plus tard. Une copie CSV est aussi gardée dans `storage/app/lots/`.

### Relire
- Colonne **Alertes** : ce qui manque ou paraît douteux, PDF scannés, références non retrouvées dans le sheet client.
- Colonnes **Référence sheet client / Ligne sheet client** : la ligne correspondante dans l'onglet de la famille.
- Les valeurs des filtres reprennent exactement les listes de l'onglet « CATEGORIES ET FILTRES ».

### Ajouter une famille
Dans `config/familles.php`, copier le bloc `mains` et adapter : onglet source, onglet résultats, consignes et listes de valeurs.

### Erreur de connexion (« Anthropic API Connection Error »)
Sous Windows, PHP n'a souvent pas la liste des certificats SSL. Pour corriger une fois pour toutes :
1. Télécharger https://curl.se/ca/cacert.pem et l'enregistrer, par ex. dans `C:\php\extras\ssl\cacert.pem`.
2. Dans le `php.ini` (la commande `php --ini` indique lequel), mettre :
   `curl.cainfo = "C:\php\extras\ssl\cacert.pem"`
   `openssl.cafile = "C:\php\extras\ssl\cacert.pem"`
3. Fermer et rouvrir le terminal, puis relancer.
