# Restaurant — Gestion carte, cuisine et stocks

Projet du **PFE Challenge EMC** — **Sujet 2 : Gestion d'un restaurant** (carte, cuisine et stocks).

Développé par **[À compléter : votre nom]**.

## Stack technique
- **Symfony 7.4** (LTS) · **PHP 8.4** · **MySQL 8** · **Doctrine ORM 3 + migrations**
- Front : **Twig + AssetMapper + Stimulus/Turbo** (Bootstrap à venir)
- Environnement **100 % Docker** : FrankenPHP (PHP + serveur web) + MySQL 8 + Mailpit

## Niveaux atteints
- [x] **Niveau 0 — Environnement** : squelette Symfony 7.4 webapp, stack Docker opérationnelle, base MySQL connectée.
- [ ] **Niveau 1 — Modélisation**
- [ ] **Niveau 2 — Règles métier**
- [ ] **Niveau 3 — Produit (auth, écrans salle/cuisine, tableau de bord)**
- [ ] **Niveau 4 — API Open Food Facts**
- [ ] **Niveau 5 — Livraison Docker**

## Ce qui fonctionne
- `docker compose up -d` démarre l'application (FrankenPHP), MySQL 8 et Mailpit.
- Application accessible sur http://localhost:8000.
- Connexion Doctrine ↔ MySQL vérifiée.

## Ce qui reste à faire
- Modélisation du domaine (ingrédients, préparations, plats, menus, stocks, commandes…), migrations et fixtures.
- Règles métier, back-office, authentification, écrans, API externe, finalisation Docker.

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
