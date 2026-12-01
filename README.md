# MagixAdvMulti

[![Release](https://img.shields.io/github/release/magix-cms/MagixAdvMulti.svg)](https://github.com/magix-cms/MagixAdvMulti/releases/latest)
[![License](https://img.shields.io/github/license/magix-cms/MagixAdvMulti.svg)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D%208.2-blue.svg)](https://php.net/)
[![Magix CMS](https://img.shields.io/badge/Magix%20CMS-4.x-success.svg)](https://www.magix-cms.com/)

**MagixAdvMulti** est un plugin hybride de gestion de « Points Forts » (réassurance, avantages, services) pour Magix CMS 4.x. Il permet d'associer des icônes vectorielles à des contenus textuels et des liens, avec une gestion unifiée pour la page d'accueil et les modules natifs.

## 🌟 Fonctionnalités principales

* **Architecture Hybride** : Permet de gérer les points forts de la **Page d'Accueil** via une interface de configuration dédiée, tout en s'injectant comme onglet contextuel dans les modules **Produits, Pages, Catégories, News et About**.
* **Scanner d'Icônes Intelligent** : Inclut la classe `IconScanner` qui détecte automatiquement les icônes disponibles dans le thème actif (`Bootstrap Icons`, `IcoMoon`, `IcoFont`) en analysant le fichier CSS compilé (`icons.css`, avec repli automatique sur le thème `default`).
* **Surcharge flexible dans le thème (Skin Override)** : Supporte la surcharge globale, par module ou par variante personnalisée directement depuis le dossier `skin/{theme}/plugins/MagixAdvMulti/`.
* **Layouts Dynamiques** : Support natif de deux modes d'affichage configurables par module via le dictionnaire Smarty :
  * `top` : Icône centrée au-dessus du titre (idéal pour l'accueil et les catégories).
  * `left` : Icône alignée à gauche avec contenu à droite (idéal pour les fiches produits, pages, actualités et à propos).
* **Interface Master-Detail AJAX** : Listing et formulaire d'édition sans rechargement de page pilotés par `MagixAjaxManager`, avec gestion des révisions de contenu.
* **Drag & Drop** : Réorganisation intuitive de l'ordre d'affichage des blocs par simple glisser-déposer.
* **SASS & Design Moderne** : Animations au survol intégrées et utilisation des variables CSS du thème (`var(--main-color)`) pour une intégration visuelle cohérente.

## ⚙️ Installation

1. Téléchargez la dernière version du plugin.
2. Placez le dossier `MagixAdvMulti` dans le répertoire `plugins/`.
3. Dans l'administration, rendez-vous dans **Extensions > Plugins** et cliquez sur **Installer**.
4. Le plugin créera automatiquement les tables `mc_plug_advmulti` et `mc_plug_advmulti_content`.
5. **Note technique** : Pour le scanner d'icônes, assurez-vous que votre thème génère un fichier `icons.css` dans son répertoire `css/`.

## 🚀 Utilisation

### Côté Administration

* **Configuration Globale (Accueil)** : Allez dans **Extensions > Plugins > MagixAdvMulti > Configurer** pour gérer les points forts affichés sur la page d'accueil.
* **Modules natifs** : Activez les cibles souhaitées dans la configuration du plugin ; un onglet **« Points Forts »** apparaît alors automatiquement dans l'édition des **Produits, Pages, Catégories, Actualités (News) et À propos (About)**.
* **Sélecteur d'icônes** : L'interface propose une recherche instantanée et un aperçu dynamique des glyphes détectés dans le thème actif.

### Côté Public (Frontend)

Le rendu est orchestré par `FrontendController::renderWidget()` et s'adapte automatiquement au contexte du hook appelé :

| Module | Hooks pris en charge | Identifiant transmis |
| :--- | :--- | :--- |
| **Accueil / Footer** | `displayHome*`, `displayFooter*` (ex. `displayHomeBottom`) | `id_home` (`0`) |
| **Produits** | `displayProduct*` (ex. `displayProductExtraContent`) | `id_product` |
| **Pages CMS** | `displayPage*` (ex. `displayPageBottom`) | `id_pages` |
| **Catégories** | `displayCategory*` (ex. `displayCategoryBottom`) | `id_cat` |
| **Actualités** | `displayNews*` | `id_news` |
| **À propos** | `displayAbout*` | `id_about` |

### Surcharge des templates dans le thème (Skin Override)

Pour personnaliser le rendu HTML sans modifier les fichiers du plugin, créez vos propres templates dans le répertoire `skin/{theme}/plugins/magixadvmulti/` (le nom en minuscules est recommandé sur serveur Linux ; le dossier `MagixAdvMulti` reste également reconnu). Le contrôleur applique l'ordre de priorité suivant :

1. `skin/{theme}/plugins/magixadvmulti/widget-{tpl}.tpl` — Variante personnalisée lorsqu'un paramètre `tpl` est passé au hook dans le template (ex. `{hook name="displayHomeBottom" tpl="compact"}`).
2. `skin/{theme}/plugins/magixadvmulti/widget-{module}.tpl` — Surcharge dédiée à un module spécifique (`widget-home.tpl`, `widget-product.tpl`, `widget-pages.tpl`, `widget-category.tpl`, `widget-news.tpl`, `widget-about.tpl`).
3. `skin/{theme}/plugins/magixadvmulti/widget.tpl` — Surcharge globale du thème appliquée à tous les modules.
4. `plugins/MagixAdvMulti/views/front/widget.tpl` — Template natif par défaut du plugin (repli).

#### Variables Smarty disponibles dans le template

Le tableau `$magix_advmulti_data` est transmis au template sélectionné avec la structure suivante :

* `$magix_advmulti_data.items` : Liste des points forts publiés dans la langue active (`id_advmulti`, `icon_advmulti`, `title_advmulti`, `desc_advmulti`, `url_advmulti`, `blank_advmulti`).
* `$magix_advmulti_data.module` : Nom du module appelant (`home`, `product`, `pages`, `category`, `news`, `about`).
* `$magix_advmulti_data.id` : Identifiant de l'élément parent (`0` pour l'accueil).
* `$magix_advmulti_data.hook` : Nom complet du hook Smarty exécuté.

## 🛠️ Architecture Technique

* **Mapping de Layout** : Le template natif `widget.tpl` utilise un dictionnaire `$layoutMap` (`top` ou `left`) selon `$magix_advmulti_data.module`, permettant d'adapter la mise en page par module sans dupliquer le balisage.
* **Cache SQL dédié** : `AdvMultiFrontDb` met en cache les requêtes de lecture pendant 24 heures sous le tag `magixadvmulti`, invalidé automatiquement lors de chaque ajout, modification, suppression ou réorganisation en administration (`CacheManager::clearFrontend('magixadvmulti')`).
* **Accessibilité UI** : Utilisation de la classe Bootstrap 5 `stretched-link` accompagnée d'un libellé masqué (`visually-hidden`) pour rendre chaque carte entièrement cliquable tout en préservant la navigation au clavier et aux lecteurs d'écran.
* **Performance du scanner** : Extraction Regex optimisée du fichier `icons.css` côté backoffice avec assainissement du chemin de thème.

## 📄 Licence

Ce projet est sous licence **GPLv3**. Voir le fichier [LICENSE](LICENSE) pour plus de détails.

Copyright (C) 2008 - 2026 Gerits Aurelien (Magix CMS)