# Journal des décisions et hypothèses

> Propositions de réponse justifiées, à relire et ajuster par l'auteur du projet.

## 2026-12-01 — Environnement (niveau 0)
- **Tout en Docker** : PHP, serveur web et MySQL en conteneurs ; aucune installation sur la machine. Reproductible et base directe du livrable du niveau 5.
- **FrankenPHP** (PHP + serveur web Caddy en un conteneur) plutôt que nginx + php-fpm : moins de pièces mobiles. Option explicitement autorisée par le sujet.
- **PHP 8.4** : les dépendances verrouillées (doctrine/orm 3.8, symfony/ux-turbo 3.8…) exigent ≥ 8.4. Le sujet demande ≥ 8.2 → conforme.
- **MySQL 8** exposé sur le port hôte 3307 (3306 déjà occupé localement).

## 2026-12-01 — Modélisation (niveau 1)
- **Préparations non stockées** : traitées comme des recettes ; la consommation descend récursivement jusqu'aux ingrédients bruts, mise à l'échelle par le rendement. *(Alternative écartée : semi-finis stockés avec leurs propres mouvements — plus réaliste mais plus lourd.)*
- **Composant polymorphe** `ingredient XOR preparation` via deux FK nullables + contrainte applicative, plutôt qu'un héritage Doctrine.
- **Grand livre `MouvementStock`** : toute variation de stock passe par un mouvement signé et tracé.
- **Montants en `DECIMAL` + `bcmath`** pour la justesse monétaire.

## 2026-12-01 — Règles métier (niveau 2)
- **Décrément de stock transactionnel** : `GestionnaireStock::servirPlat()` développe la recette récursivement (`ExpanseurRecette`), puis, dans une transaction Doctrine, **verrouille** les ingrédients (`LockMode::PESSIMISTIC_WRITE`), vérifie la disponibilité (tout ou rien), décrémente et trace chaque sortie. Évite les accès concurrents et les stocks négatifs.
- **Disponibilité** : `CalculateurDisponibilite` calcule le nombre de portions réalisables (minimum sur les ingrédients) ; un plat est indisponible dès qu'un ingrédient manque pour une portion. Recalcul après chaque variation de stock.
- **Conversion d'unités** : value object `Mesure` + service `ConvertisseurUnite` (facteur vers l'unité de base par dimension) ; toute conversion entre dimensions différentes (ex. kg → pièce) lève `ConversionIncoherenteException`.
- **Inventaire** : `ServiceInventaire` fige le stock théorique au démarrage, calcule les écarts à la clôture et génère des mouvements d'ajustement.
- **Tests** : unitaires (sans base) + fonctionnels (base `app_test` dédiée), lançables via `composer test`. L'utilisateur MySQL applicatif reçoit les privilèges sur `app_%` (script d'init).

## 2026-12-01 — Produit (niveau 3)
- **Authentification** par formulaire sur l'entité `Utilisateur` (email), avec **hiérarchie de rôles** : `ROLE_GERANT` ⊃ `ROLE_SERVEUR`, `ROLE_CUISINE` (« le gérant voit tout »). Contrôle d'accès par préfixe d'URL (`/salle`, `/cuisine`, `/gerant`, `/admin`).
- **Salle** : écran tablette ne proposant que les **plats disponibles** ; le prix de vente est figé à l'ajout, le coût matière au service.
- **Cuisine temps réel** : statut par ligne (en attente → en préparation → prêt → servi). Rafraîchissement automatique par **Turbo** (visite de la même URL avec *morphing* du DOM), suspendu pendant l'envoi d'un formulaire pour ne pas interrompre une action. Le passage à « servi » déclenche le décrément de stock transactionnel du niveau 2 et fige le coût.
- **Tableau de bord gérant** : marge par plat (prix − coût matière), plats les plus vendus, suggestions de réapprovisionnement (seuil + consommation moyenne sur 30 jours).
- **Front** : Twig + AssetMapper + Stimulus/Turbo, Bootstrap 5.

## 2026-12-02 — API Open Food Facts (niveau 4)
- **Client dédié `ClientOpenFoodFacts`** (API v2 `/product/{code}.json`) : **User-Agent identifiant** (recommandé par Open Food Facts, sans donnée personnelle), **timeout** court et **mise en cache** des réponses (pool `cache.open_food_facts`, 7 jours) pour ne pas réinterroger l'API à chaque calcul.
- **Robustesse > exhaustivité** : la recherche ne lève jamais d'exception. Trois issues — `TROUVE`, `INTROUVABLE`, `ERREUR`. Les erreurs réseau **ne sont pas mises en cache** (réessai possible). On **ne remplace jamais** une donnée connue par une donnée manquante : en cas d'`INTROUVABLE`/`ERREUR`, la **saisie manuelle est conservée** et l'incertitude signalée.
- **Mapping des tags** Open Food Facts (`en:milk`, `fr:gluten`…) vers l'enum interne `Allergene` ; préfixe de langue ignoré, tags inconnus écartés. Couvre les 14 allergènes réglementaires.
- **Agrégation sur le plat** (`SynchroniseurAllergenes`) : réutilise l'`ExpanseurRecette` du niveau 2 pour déplier la recette (préparations comprises) et faire l'**union** des allergènes des ingrédients. Le plat est marqué **« non vérifié »** dès qu'un ingrédient de sa recette ne l'est pas. Résultat **mis en cache** sur `Plat.allergenesCalcules` (lecture rapide pour la carte), recalculable par la commande `app:allergenes:synchroniser`.
- **Carte publique** `/carte` (accès `PUBLIC_ACCESS`) : plats par catégorie, prix et badges d'allergènes, avec mention explicite quand les allergènes ne sont pas vérifiés.
- **Tests sans réseau** : `MockHttpClient` simule toutes les réponses (trouvé, introuvable/404, erreur 500, erreur transport, cache) ; **aucun appel réseau réel** dans la suite.

## 2026-12-02 — Livraison Docker (niveau 5)
- **`docker compose up` tout-en-un** : un **entrypoint applicatif** (`.docker/php/docker-entrypoint.sh`) prépare l'application au démarrage — installation des dépendances si `vendor/` est absent (cas d'un clone vierge, le code étant monté en volume en dev), génération d'un `APP_SECRET` local, attente de la base, **migrations**, puis **fixtures au premier démarrage uniquement**.
- **Fixtures une seule fois** : un marqueur `var/.bootstrap-done` (dans le volume persistant) évite d'écraser les données à chaque redémarrage. Réinitialisation volontaire par `docker compose down -v`.
- **Aucun secret dans le dépôt** : l'`APP_SECRET` est généré à la volée dans `.env.local` (ignoré par git) ; `.env.example` documente les variables sans valeur sensible.
- **Enchaînement propre** : l'entrypoint ne prépare l'application que pour le démarrage du serveur puis passe la main à l'entrypoint FrankenPHP d'origine (`docker-php-entrypoint`). Définir un `ENTRYPOINT` réinitialisant le `CMD` hérité, celui-ci est redéclaré explicitement dans le `Dockerfile`.
- **Fins de ligne** : `.gitattributes` force le **LF** (scripts exécutés sous Linux) pour éviter qu'un `CRLF` ne casse l'entrypoint dans le conteneur.
- **Guide `INSTALL.md`** : prérequis, ports, comptes de démonstration, commandes et dépannage. Procédure validée depuis un **clone vierge** dans un dossier séparé.

## Questions à trancher — propositions

### 1. Le coût d'un plat déjà servi change-t-il si le prix d'achat d'un ingrédient évolue ?
**Non — le coût est figé au service.** `LigneCommande.coutMatiereUnitaire` (et `prixVenteUnitaire`) sont gelés au moment du service. L'évolution d'un prix d'achat met à jour `Ingredient.coutUnitaire` (PMP) et n'affecte donc que les **futurs** services. On garantit des marges historiques stables et un reporting fiable.

### 2. Comment enregistrer les pertes (casse, péremption, erreur en cuisine) ?
Via une **entité `Perte` dédiée** (ingrédient, quantité, unité, motif, utilisateur, date) qui génère un `MouvementStock` de type `PERTE`. Avantage sur un simple ajustement d'inventaire : les pertes sont **tracées par motif** et exploitables en reporting (taux de perte, coût des pertes).

### 3. Un menu « entrée + plat + dessert au choix » est-il un plat comme les autres ?
**Non.** Un `Menu` est une **offre composite à prix fixe**, structurée en sections proposant un choix de plats. À la commande, il se **déplie en lignes-enfants** (les plats choisis) qui réutilisent la logique de coût et de décrément de stock du plat. On évite de dupliquer les recettes et on conserve un calcul de coût/stock unique au niveau du plat. Le prix facturé reste celui du menu (porté par la ligne-menu parente ; suppléments éventuels par choix).

### 4. Le stock d'un ingrédient peut-il devenir négatif ?
**Non, par défaut.** Une portion qui ferait passer le stock sous zéro rend le plat **indisponible** (logique du niveau 2) et la sortie est refusée. Le stock n'évolue que via `MouvementStock` ; un écart constaté se corrige par **inventaire/ajustement**. *(Un commutateur « autoriser le négatif » reste envisageable mais désactivé.)*

### 5. Que faire quand l'information allergène est absente ou incohérente ?
- Indicateur **`allergenesVerifies`** par ingrédient ; **saisie manuelle de secours** toujours possible.
- Un plat est marqué **« allergènes non vérifiés »** si au moins un ingrédient de sa recette (directe ou via préparation) n'est pas vérifié.
- En cas d'API Open Food Facts absente/en erreur/incohérente (niveau 4) : on conserve la dernière valeur connue ou la saisie manuelle, et on signale l'incertitude plutôt que d'afficher une information fausse.
