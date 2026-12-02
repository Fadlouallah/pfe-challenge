# Guide d'installation

Application de gestion de restaurant (carte, cuisine, stocks) — **100 % Docker**.
Aucune installation de PHP, Composer ou MySQL n'est nécessaire sur la machine.

## 1. Prérequis

- **Docker** et **Docker Compose** (Docker Desktop sur Windows/macOS, ou Docker Engine + plugin Compose sur Linux).
- Les **ports** suivants doivent être libres sur la machine hôte :

  | Port | Service |
  |------|---------|
  | 8000 | Application web |
  | 3307 | MySQL (accès externe facultatif) |
  | 8025 | Mailpit (webmail de test) |
  | 1025 | Mailpit (SMTP) |

- Environ **2 Go** d'espace disque (images Docker + dépendances) et une connexion Internet au **premier** démarrage (téléchargement des images et des dépendances Composer).

## 2. Installation

```bash
# 1. Récupérer le projet
git clone https://github.com/Fadlouallah/pfe-challenge.git
cd pfe-challenge/restaurant

# 2. Démarrer la stack (construit l'image au premier lancement)
docker compose up -d

# 3. Suivre l'initialisation jusqu'au message « Application prête »
docker compose logs -f php
```

**Aucune configuration manuelle n'est requise.** Au premier démarrage, le conteneur applicatif réalise automatiquement :

1. l'installation des dépendances Composer (si absentes) ;
2. la génération d'un `APP_SECRET` local dans `.env.local` (jamais commité) ;
3. l'attente de la base de données puis l'application des **migrations** Doctrine ;
4. le chargement des **données de démonstration** (fixtures) — **uniquement au tout premier démarrage**.

> ⏳ La première initialisation prend **environ 1 minute** (migrations + données de démonstration). L'application répond dès l'affichage de `[init] Application prête : http://localhost:8000` dans les logs. La toute première page affichée peut mettre quelques secondes (compilation du cache de développement), puis la navigation est instantanée.

## 3. Accès

| Service | URL |
|---------|-----|
| **Carte publique** (sans connexion) | http://localhost:8000/carte |
| **Application** (connexion) | http://localhost:8000 |
| **Back-office** (gérant) | http://localhost:8000/admin |
| **Mailpit** (mails de test) | http://localhost:8025 |

### Comptes de démonstration

Mot de passe commun : **`password`**

| Rôle | Identifiant | Accès |
|------|-------------|-------|
| Gérant | `gerant@resto.test` | Tableau de bord, back-office, tous les écrans |
| Cuisine | `cuisine@resto.test` | Écran cuisine temps réel |
| Serveur | `serveur@resto.test` | Prise de commande en salle |

## 4. Commandes utiles

```bash
docker compose up -d                  # démarrer
docker compose down                   # arrêter (conserve les données)
docker compose down -v                # arrêter et RÉINITIALISER les données
docker compose logs -f php            # suivre les logs applicatifs
docker compose exec php bin/console <commande>   # console Symfony
docker compose exec php composer test            # lancer la suite de tests
```

### Recharger des données de démonstration propres

```bash
docker compose exec php bin/console doctrine:fixtures:load
```

## 5. Dépannage

| Symptôme | Cause probable / solution |
|----------|---------------------------|
| « port is already allocated » | Un autre service occupe 8000/3307/1025/8025. Libérez-le, ou adaptez les ports dans `compose.override.yaml`. |
| La page ne répond pas juste après `up` | L'initialisation n'est pas terminée. Attendez le message `[init] Application prête` dans `docker compose logs -f php`. |
| Erreur de connexion à la base | La base démarre un peu après le conteneur applicatif ; l'entrypoint attend automatiquement. En cas de blocage, `docker compose restart php`. |
| Repartir d'une base vierge | `docker compose down -v` puis `docker compose up -d` (supprime les volumes et recharge les fixtures). |
| Après modification du `Dockerfile` ou des dépendances | `docker compose build php` puis `docker compose up -d --force-recreate php`. |
| Windows — lenteurs ou erreurs de cache | Les dossiers `vendor/` et `var/` sont volontairement placés dans des volumes Docker (et non en bind mount) pour éviter la lenteur de lecture et les erreurs de cache sous Windows ; aucune action requise. |

## 6. Architecture des conteneurs

- **php** — FrankenPHP (PHP 8.4 + serveur web Caddy intégré) servant l'application Symfony.
- **database** — MySQL 8.0 (volume persistant `database_data`).
- **mailer** — Mailpit, serveur SMTP de test avec interface web.

La configuration de base est dans `compose.yaml` ; les surcharges de développement (montage du code source, ports, Mailpit) dans `compose.override.yaml`, chargé automatiquement par Docker Compose.
