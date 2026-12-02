# Restaurant — Gestion carte, cuisine et stocks

Projet du **PFE Challenge EMC** — **Sujet 2 : Gestion d'un restaurant** (carte, cuisine et stocks).

Développé par **[À compléter : votre nom]**.

## Stack technique
- **Symfony 7.4** (LTS) · **PHP 8.4** · **MySQL 8** · **Doctrine ORM 3 + migrations**
- Front : **Twig + AssetMapper + Stimulus/Turbo** (Bootstrap à venir)
- Environnement **100 % Docker** : FrankenPHP (PHP + serveur web) + MySQL 8 + Mailpit

## Niveaux atteints
- [x] **Niveau 0 — Environnement** : squelette Symfony 7.4 webapp, stack Docker opérationnelle, base MySQL connectée.
- [x] **Niveau 1 — Modélisation** : 20 entités + enums, migration initiale, fixtures réalistes, back-office EasyAdmin, docs du modèle.
- [x] **Niveau 2 — Règles métier** : décrément de stock récursif et transactionnel (verrouillage), disponibilité automatique, conversion d'unités, inventaire, pertes, tests PHPUnit.
- [x] **Niveau 3 — Produit** : authentification + rôles, prise de commande en salle (tablette), écran cuisine temps réel (Turbo), tableau de bord gérant (marges, best-sellers, réappro).
- [x] **Niveau 4 — API Open Food Facts** : allergènes par code-barres (HttpClient + cache + User-Agent identifiant), agrégation sur les plats via la recette, carte publique avec indicateur « allergènes non vérifiés », tests sans réseau (MockHttpClient).
- [ ] **Niveau 5 — Livraison Docker**

## Ce qui fonctionne
- `docker compose up -d` démarre l'application (FrankenPHP), MySQL 8 et Mailpit.
- Application accessible sur http://localhost:8000.
- **Carte publique** (sans authentification) sur http://localhost:8000/carte : plats par catégorie, prix et allergènes.
- **Back-office** de gestion sur http://localhost:8000/admin (carte, préparations, stocks, achats, commandes).
- Modèle complet (20 entités), migration Doctrine et **fixtures réalistes** (~50 ingrédients, 20 plats, préparations, menus, 5 fournisseurs, historique d'achats et ~90 commandes).

## Charger les données de démonstration
```bash
docker compose exec php bin/console doctrine:migrations:migrate   # schéma
docker compose exec php bin/console doctrine:fixtures:load         # données
```

## Lancer les tests
Une seule commande (crée la base de test, recrée le schéma, exécute PHPUnit) :
```bash
docker compose exec php composer test
```
Tests unitaires (conversion d'unités, expansion récursive, coût, disponibilité) et fonctionnels (décrément transactionnel, pertes, inventaire) sur une base de test dédiée (`app_test`).

## Synchroniser les allergènes
```bash
docker compose exec php bin/console app:allergenes:synchroniser   # enrichit depuis Open Food Facts + agrège sur les plats
docker compose exec php bin/console app:allergenes:synchroniser --sans-api   # seulement ré-agréger (hors ligne)
```

## Ce qui reste à faire
- Finalisation de la livraison Docker (niveau 5) : `docker compose up` tout-en-un, `INSTALL.md`, test depuis un clone vierge.

## Rôles et écrans
Après connexion, chaque rôle est redirigé vers son écran :
| Rôle | Écran | Compte de démo |
|---|---|---|
| Serveur | Prise de commande en salle (`/salle`) | serveur@resto.test |
| Cuisine | Écran cuisine temps réel (`/cuisine`) | cuisine@resto.test |
| Gérant | Tableau de bord + back-office (`/gerant`, `/admin`) | gerant@resto.test |

Mot de passe de démonstration : `password` (le gérant a accès à tous les écrans).

## Démarrer le projet
Prérequis : **Docker** + **Docker Compose**.

```bash
# 1. Copier la configuration locale et renseigner les secrets
cp .env.example .env.local          # puis générer un APP_SECRET

# 2. Démarrer la stack
docker compose up -d

# 3. Ouvrir l'application
#    http://localhost:8000        (application)
#    http://localhost:8025        (Mailpit)
```

Commandes utiles :
```bash
docker compose exec php bin/console <commande>   # console Symfony
docker compose exec php composer <commande>      # composer
docker compose logs -f php                        # logs
```

> Un guide d'installation détaillé (`INSTALL.md`) et la documentation (`docs/`) seront ajoutés aux niveaux suivants.
