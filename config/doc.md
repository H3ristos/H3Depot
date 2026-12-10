# Configuration de Depot

Tout ce qui se règle se trouve dans `config/`. Chaque fichier ne contient que des paramètres (`define(...)`),
jamais de logique. **Un changement s'applique au rechargement de la page** (avec OPcache : au plus
`opcache.revalidate_freq` secondes plus tard, 2 s par défaut). Aucun autre fichier n'est à modifier.

| Fichier | Rôle |
|---|---|
| `app.php` | Titre, logo, mode, fuseau horaire, langue, Font Awesome |
| `logo.php` | Image Base64 du logo |
| `tabs.php` | Onglets du menu latéral et blocs qu'ils affichent |
| `disks.php` | Disques virtuels (emplacements, capacité) |
| `quick_access.php` | Tuiles « Accès rapide » de l'Accueil |
| `security.php` | Politique de sécurité du contenu (CSP) |
| `structures.php` | Structures de l'interface (formes, espacements, typographie, disposition) |
| `explorer.php` | Affichage, tri, éléments masqués, aperçus |
| `share.php` | Liens de téléchargement courts et temporaires |
| `downloads.php` | Historique et statistiques des téléchargements |
| `icons.php` | Icônes de fichiers et de dossiers |
| `thumbnails.php` | Miniatures d'images |
| `cache.php` | Cache et actualisation en arrière-plan |
| `storage.php` | Calcul de l'espace utilisé (repli) |
| `themes.php`, `themes/*.php` | Thèmes et couleurs |
| `preferences.php` | Préférences par adresse IP, proxies de confiance |

---

## `app.php` — application

| Constante | Effet |
|---|---|
| `APP_ENV` | `'development'` : erreurs affichées. `'production'` : erreurs seulement journalisées. **Mettre `production` en ligne.** |
| `APP_TITLE` | Nom affiché dans le header et le titre des onglets. |
| `APP_LOGO` | Logo du header : `type` = `'base64'` (image de `logo.php`), `'image'` (URL dans `value`) ou `'icon'` (classes Font Awesome dans `value`). `fallback` = icône Font Awesome affichée si l'image est absente ou invalide. |
| `APP_TIMEZONE` | Fuseau horaire des dates (ex : `'Europe/Paris'`). |
| `APP_CHARSET`, `APP_LANG` | Encodage (`UTF-8`) et langue (`fr`) de la page. |
| `FONT_AWESOME_URL` | Feuille de style Font Awesome, relative à `www/` (`assets/fontawesome/css/all.min.css` : hébergée avec le site, fonctionne sans internet). Une adresse `https://` (CDN) demande aussi `CSP_EXTRA` dans `security.php`. |
| `APP_STYLESHEET` | Feuille de style principale (relative à `www/`). |
| `DEFAULT_PAGE` | Page ouverte sans paramètre (`home`). |

## `logo.php` — image du logo

```php
define('APP_LOGO_IMAGE', ['mime' => 'image/png', 'base64' => 'iVBOR...']);
```

- `mime` : `image/png`, `image/jpeg`, `image/gif`, `image/webp`, `image/avif` ou `image/svg+xml`.
- `base64` : le fichier image encodé, **sans** le préfixe `data:image/...;base64,`.
  Linux/macOS : `base64 -w0 logo.png` — Windows (PowerShell) : `[Convert]::ToBase64String([IO.File]::ReadAllBytes("logo.png"))`.
- L'image est affichée à 28 px de haut, proportions conservées. Prévoir 56 px de haut minimum (écrans haute densité).
- Maximum 1 Mo décodé. Image invalide : l'icône `fallback` s'affiche et l'erreur est dans le journal PHP.

## `tabs.php` — onglets et blocs

Un **onglet** est une page du site, listée dans le menu latéral, qui affiche une suite de **blocs**. « Accueil » et
« Récents » sont des onglets comme les autres : on peut les modifier, les désactiver ou en créer d'autres.

```php
define('TABS', [
    'activite' => [                       // identifiant : minuscules, chiffres, _ et - ; adresse ?page=tab&id=activite
        'label'    => 'Activité',         // nom dans le menu
        'icon'     => 'fa-solid fa-chart-line',
        'enabled'  => true,               // false = retiré du menu (la page reste accessible par son adresse)
        'position' => 'top',              // 'top' = au-dessus des disques virtuels, 'bottom' = en dessous
        'section'  => 'Navigation',       // titre de la section du menu ('' = sans titre)
        'title'    => 'Tableau de bord',  // titre de la page (défaut : label)
        'blocks'   => [
            ['type' => 'storage',        'title' => 'Espace',       'width' => 'half'],
            ['type' => 'download_stats', 'title' => 'Statistiques', 'width' => 'half'],
            ['type' => 'disks'],
        ],
    ],
]);
```

L'ordre des onglets dans `TABS` est l'ordre du menu. Les onglets de même `position` et de même `section` sont groupés.
Les adresses `?page=home` et `?page=recent` restent celles des onglets `home` et `recent`.
Si l'onglet `home` n'existe plus, le premier onglet du menu s'ouvre à sa place.

### Options communes à tous les blocs

| Option | Effet |
|---|---|
| `type` | Type de bloc (liste ci-dessous). |
| `title` | Titre du bloc. `''` = sans titre ; absent = titre par défaut du type. |
| `width` | `'full'` (défaut), `'two_thirds'`, `'half'`, `'third'` ou `'quarter'`. Les blocs se placent côte à côte tant que la ligne a de la place ; sous 900 px de large, ils s'empilent. |
| `enabled` | `false` = bloc non affiché, sans l'effacer de la configuration. |

### Blocs proposés

| Type | Contenu | Options propres |
|---|---|---|
| `quick_access` | Tuiles des dossiers d'accès rapide (`quick_access.php`) | `ids` : liste d'identifiants à afficher (défaut : tous), ex : `['documents', 'images']` |
| `recent_downloads` | Tableau des derniers fichiers téléchargés | `limit` : 1 à 100 (défaut : `DOWNLOADS_DISPLAY_LIMIT`) |
| `disks` | Tuiles des disques virtuels avec l'espace utilisé | `ids` : liste d'identifiants de disques (défaut : tous) |
| `storage` | Barre d'utilisation de l'espace, tous disques réunis | — |
| `download_stats` | Nombre de téléchargements, volume, fichiers différents, dernier téléchargement | — |
| `text` | Texte libre (retours à la ligne conservés, HTML affiché tel quel, jamais interprété) | `text` : le texte |
| `links` | Liens personnalisés | `items` : liste de `['label' => ..., 'url' => ...]`, avec en option `icon` (Font Awesome), `description`, `new_tab` (`true`/`false`) |

Adresses acceptées pour `links` : `https://...`, `http://...` ou internes `?page=...` (rien d'autre, par sécurité).

Une erreur (identifiant d'onglet invalide, type de bloc inconnu, lien invalide) ignore uniquement l'élément concerné et
est écrite dans le journal PHP : le reste du site continue de fonctionner.

Ajouter un nouveau type de bloc (développeur) : fonction `control_block_<type>` dans `control/blocks.php`, modèle
`page/blocks/<type>.php`, et inscription dans `control_block_types()`.

## `disks.php` — disques virtuels

`VIRTUAL_DISKS` : liste de disques. Un disque réunit un ou plusieurs dossiers physiques.

| Champ | Effet |
|---|---|
| `id` | Identifiant unique (lettres, chiffres, `_`, `-`). Utilisé dans les URL. |
| `name` | Nom affiché dans le menu. |
| `capacity` | Capacité virtuelle en Go (> 0). La capacité globale est la somme de ces valeurs. |
| `paths` | Dossiers : `'C:/ici'`, `'D:\\data'`, `'//serveur/partage'` (UNC) ou `'/mnt/stockage'`. |

Plusieurs `paths` : leur contenu est fusionné (un même nom n'apparaît qu'une fois). Changer `paths` d'un disque fait
recalculer son espace utilisé en arrière-plan.

## `quick_access.php` — Accès rapide

`QUICK_ACCESS` : une tuile par dossier sur l'Accueil. Chaque tuile ouvre un dossier **d'un disque virtuel** dans l'explorateur.

| Champ | Effet |
|---|---|
| `id` | Identifiant unique (lettres, chiffres, `_` et `-`). |
| `name` | Nom affiché sur la tuile. |
| `disk` | Identifiant d'un disque de `disks.php` (`storage_01`...). Un disque inconnu = entrée ignorée (journalisée). |
| `path` | Chemin du dossier dans ce disque, avec des `/` et sans `/` au début : `'Users/Moi/Documents'`. `''` = racine du disque. |

Exemple : `['id' => 'docs', 'name' => 'Documents', 'disk' => 'storage_01', 'path' => 'Users/Moi/Documents']`.
La taille affichée est celle du contenu réel (sous-dossiers inclus). Dossier introuvable : la tuile reste affichée avec
« Indisponible ». Pour un dossier hors des disques actuels, déclarer d'abord un disque dans `disks.php`.

## `security.php` — en-têtes de sécurité

| Constante | Effet |
|---|---|
| `CSP_ENABLED` | `true` : envoie `Content-Security-Policy` avec les pages (scripts uniquement depuis `www/js/`). |
| `CSP_EXTRA` | Sources supplémentaires par directive (`img-src`, `style-src`, `font-src`), séparées par des espaces. Vides par défaut. Exemple : `'img-src' => 'https://exemple.org'` pour un logo hébergé ailleurs. |
| `FILE_CSP` | Politique des fichiers affichés dans le navigateur (`'sandbox'`). Les PDF n'en reçoivent pas (le lecteur de Chrome la refuse). `''` pour désactiver. |

## `explorer.php` — explorateur de fichiers

| Constante | Effet |
|---|---|
| `EXPLORER_VIEW_MODES` | Modes d'affichage proposés (identifiant => libellé). |
| `EXPLORER_SORT_CRITERIA`, `EXPLORER_SORT_ORDERS` | Critères et ordres de tri proposés. |
| `EXPLORER_DEFAULTS` | Valeurs par défaut d'un visiteur sans préférence : `view_mode` (`details`), `show_extensions` (`'1'`/`'0'`), `show_hidden` (`'0'` : éléments masqués non affichés), `sort_by`, `sort_order`. Chaque visiteur peut ensuite changer, son choix est gardé par adresse IP. |
| `EXPLORER_MAX_ENTRIES` | Nombre maximal d'éléments listés par dossier (5000). Les éléments masqués comptent dans cette limite. |
| `EXPLORER_SAVE_ACTION` | Adresse de l'action qui enregistre les préférences d'affichage (ne pas modifier). |
| `EXPLORER_RIGHT_CLICK_DOWNLOAD` | `true` : le clic droit sur un fichier le télécharge directement (au lieu du menu). |
| `EXPLORER_PREVIEW_TYPES` | Extensions affichables dans le navigateur (`extension => [type, type MIME]`). Tout le reste est téléchargé. **Ne jamais y ajouter html, svg, js** (ils s'exécuteraient dans le site). |
| `EXPLORER_SHOW_PROTECTED_SYSTEM_FILES` | `true` : les fichiers protégés du système (Hidden + System) deviennent affichables quand « Éléments masqués » est coché. |
| `EXPLORER_FALLBACK_SYSTEM_NAMES` | Noms toujours masqués comme éléments système (`$RECYCLE.BIN`, `System Volume Information`, `desktop.ini`, `Thumbs.db`, `pagefile.sys`...). Insensible à la casse. Ajouter ici tout nom à cacher systématiquement. |

### Éléments masqués (comme l'Explorateur Windows)

- Attribut **Hidden** : masqué, sauf si la case « Éléments masqués » de la barre d'outils est cochée.
- **Hidden + System** : masqué même avec la case cochée (sauf `EXPLORER_SHOW_PROTECTED_SYSTEM_FILES = true`).
- **System** seul : affiché (comme Windows).
- Les éléments ne sont jamais supprimés ; ils restent comptés dans l'espace utilisé et accessibles par URL directe.
- Diagnostic : `php bin/check_attributes.php "C:/"` montre ce que Windows renvoie et ce qui sera masqué.

## `share.php` — liens de téléchargement

Menu clic droit d'un fichier :

- **Copier le lien de téléchargement** : lien court `?page=s&id=<code>`, valable `SHARE_LINK_TTL`, sans révéler le chemin.
  Expiré, il répond « 410 ». Le téléchargement est enregistré dans l'historique.
- **Copier le lien de téléchargement brut** : `?page=download&id=<disque>&path=<chemin>`, permanent.

| Constante | Effet |
|---|---|
| `SHARE_LINK_TTL` | Durée de validité en secondes (`72 * 3600` = 72 h ; minimum 60). |
| `SHARE_PATH` | Dossier des liens (`data/share/`, inscriptible, hors de `www/`). Les liens expirés sont supprimés automatiquement. |
| `SHARE_CODE_LENGTH` | Longueur du code (8 à 32, 10 par défaut). |
| `SHARE_CREATE_ACTION` | Adresse de création (ne pas modifier). |

Pour révoquer un lien : supprimer son fichier dans `data/share/`.

## `downloads.php` — téléchargements

`DOWNLOADS_PATH` (dossier, inscriptible), `DOWNLOADS_HISTORY_FILE` (historique, jamais purgé),
`DOWNLOADS_STATS_FILE` (statistiques, reconstruites si besoin), `DOWNLOADS_DISPLAY_LIMIT` (lignes affichées sur
l'Accueil, 10), `DOWNLOADS_CHUNK_SIZE` (taille des blocs envoyés, 256 Ko).

## `icons.php` — icônes

`ICONS_PATH` / `ICONS_URL` : dossier des icônes de fichiers (`www/assets/icon/<extension>.webp|png`).
Pour une nouvelle extension, déposer le fichier dans ce dossier. `FILE_ICON_FALLBACK` : icône Font Awesome d'un fichier
sans icône dédiée. `FOLDER_ICON` : icône des dossiers.

## `thumbnails.php` — miniatures

`THUMBNAIL_TYPES` (extensions concernées), `THUMBNAIL_SIZES` (tailles générées), `THUMBNAIL_MODE_SIZES` (taille selon le
mode d'affichage ; chaque valeur doit figurer dans `THUMBNAIL_SIZES`), `THUMBNAIL_QUALITY` (1–100),
`THUMBNAIL_MAX_PIXELS` (image refusée au-delà), `THUMBNAIL_PREGENERATE_LIMIT` / `THUMBNAIL_PREGENERATE_TIME` (miniatures
préparées à l'avance), `THUMBNAIL_RETENTION` (suppression des miniatures inutilisées). Nécessite l'extension PHP `gd`.

## `cache.php` — cache et actualisation

| Constante | Effet |
|---|---|
| `CACHE_PATH` | Dossier du cache (`data/cache/`, inscriptible, hors de `www/`). |
| `CACHE_REFRESH_INTERVAL` | Intervalle d'actualisation en secondes (3600 ; minimum 10). |
| `CACHE_AUTO_START` | `true` : une visite lance l'actualisation en arrière-plan. `false` : seulement `bin/cache_worker.php` (cron). |
| `CACHE_PHP_BINARY` | Chemin de `php` / `php.exe` si la détection automatique échoue. |
| `CACHE_SCAN_TIME_LIMIT` | Durée maximale du parcours complet d'un disque. |
| `CACHE_VALIDATE_DIRECTORY_MTIME` | `true` : la liste d'un dossier est relue dès qu'il change (ajout, suppression, renommage). |
| `CACHE_DIRECTORY_RETENTION` | Un dossier non consulté depuis ce délai quitte le cache (7 jours). |
| `CACHE_MAX_DIRECTORIES` | Nombre maximal de dossiers en cache (2000). |

Pour tout vider : supprimer le contenu de `data/cache/` (il se reconstruit seul).

## `storage.php` — espace utilisé

`STORAGE_SCAN_TIME_LIMIT` : durée maximale (secondes) du calcul fait pendant une visite. Utilisé seulement si
l'actualisation en arrière-plan est impossible.

## `themes.php` et `themes/*.php` — thèmes

- `DEFAULT_THEME` : thème des visiteurs sans choix (`default`, `latte`, `frappe`, `macchiato`, `mocha`).
- `AVAILABLE_THEMES` : thèmes proposés dans les Paramètres (identifiant => `label` + `file`).
- `THEMES_PATH` : dossier des fichiers de thème.
- Ajouter un thème : copier un fichier de `themes/`, changer les couleurs, le déclarer dans `AVAILABLE_THEMES`.
- Chaque clé de `'ui'` devient la variable CSS `--color-<clé>` ; `'scheme'` vaut `'light'` ou `'dark'`.
  Un thème invalide retombe sur `default`.

## `preferences.php` — préférences par IP

- `PREFERENCES_PATH` : dossier des préférences (`data/preferences/`, un fichier `<ip>.txt` par visiteur, inscriptible).
- `TRUSTED_PROXIES` : IP des reverse proxies de confiance (ex : `['127.0.0.1']`). **À renseigner si Depot est derrière
  un proxy**, sinon tous les visiteurs partagent les préférences de l'IP du proxy.

---

## Dossiers qui doivent être inscriptibles par PHP

`data/cache/`, `data/preferences/`, `data/downloads/`, `data/share/`.

## `structures.php` — structures de l'interface

Une structure règle la **forme** de l'interface, jamais ses couleurs (voir `themes.php`). Les deux se choisissent séparément
dans la popup des paramètres.

| Constante | Effet |
|---|---|
| `DEFAULT_STRUCTURE` | Structure active tant que le visiteur n'a rien choisi (`'classic'`). |
| `STRUCTURES_PATH` | Dossier des fichiers de structure (`config/structures/`). |
| `AVAILABLE_STRUCTURES` | `id => ['label' => ..., 'description' => ..., 'file' => ...]`. |

Pour ajouter une structure : copier `config/structures/classic.php`, modifier les valeurs, l'ajouter dans `AVAILABLE_STRUCTURES`.
**Tous** les réglages doivent être présents, sinon la structure est ignorée (journalisée) et `classic` s'applique.

| Réglage (`tokens`) | Rôle et valeurs admises |
|---|---|
| `radius` | Coins des boutons, lignes et champs (longueur : `10px`, `0.5rem`, `0`). |
| `radius-card` | Coins des cartes : tuiles, blocs, fenêtre des paramètres. |
| `radius-popup` | Coins des menus déroulants et du clic droit. |
| `radius-pill` | Coins de la barre de recherche et des barres de progression (`999px` = capsule, `0px` = carré). |
| `radius-round` | Coins des boutons ronds (burger, paramètres, retour) : `50%` = rond. |
| `border-width` | Épaisseur des bordures et séparateurs (`0px` = aucune). |
| `active-bar` | Largeur du trait de l'élément actif du menu (`0px` = aucun). |
| `header-height` | Hauteur du header. |
| `sidebar-width` | Largeur du menu latéral sur ordinateur. |
| `search-width` | Largeur maximale de la barre de recherche. |
| `content-padding` | Marge intérieure du contenu sur ordinateur (réduite automatiquement sur téléphone). |
| `content-max-width` | Largeur maximale de la colonne de contenu : `100%` = toute la page, `1100px` = colonne centrée (la barre d'outils suit). |
| `tile-min-width` | Largeur minimale d'une tuile (le nombre de colonnes en découle). |
| `tile-icon-size` | Taille de l'icône des tuiles de l'Accueil. |
| `density` | Multiplicateur des espacements (nombre de `0.5` à `1.6` ; `1` = normal). |
| `font` | `system`, `humanist`, `serif` ou `mono` (polices du système : rien à télécharger). |
| `font-size` | Taille du texte de base. |
| `label-transform` | Petits titres : `uppercase` ou `none`. |
| `label-spacing` | Espacement des lettres des petits titres (`0.06em`). |
| `motion` | Durée des transitions (`0.15s` ; `0s` = aucune animation). |
| `card-fill` | Fond des cartes, parmi les couleurs du thème : `sidebar`, `surface`, `background` ou `transparent`. |
| `shadow-card` | Ombre des cartes : `none`, `border`, `soft`, `medium`, `strong` ou `hard`. |
| `shadow-popup` | Ombre des menus : mêmes valeurs. |
| `sidebar-side` | Côté du menu : `left` ou `right` (le tiroir des petits écrans suit). Sans effet avec `nav` = `top` ou `dock`. |
| `nav` | Forme de la navigation sur ordinateur : `sidebar` (menu latéral), `rail` (colonne d'icônes, `sidebar-width` donne sa largeur), `top` (barre horizontale sous l'en-tête), `dock` (barre d'icônes flottante en bas) ou `floating` (menu et contenu en cartes séparées). Sur tablette et téléphone, le tiroir est toujours utilisé. |
| `header-style` | En-tête : `bar` (fond et bordure) ou `flat` (sur le fond de la page, sans bordure). |
| `tile-layout` | Tuiles de l'Accueil : `row` (icône à gauche) ou `stack` (icône au-dessus du nom, centrée). |
| `row-style` | Lignes des modes Détails, Liste, Petites icônes et Contenu : `plain`, `striped` (une sur deux grisée) ou `bordered` (filet entre les lignes). |

Les ombres sont calculées à partir des couleurs du thème actif : une structure n'ajoute donc aucune couleur.
