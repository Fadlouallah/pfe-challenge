# Modèle de données

Sujet 2 — gestion d'un restaurant (carte, cuisine, stocks).

## Diagramme entités-relations

```mermaid
erDiagram
    Categorie ||--o{ Plat : "classe"
    Plat ||--o{ LigneRecette : "recette"
    Ingredient |o--o{ LigneRecette : "composant"
    Preparation |o--o{ LigneRecette : "composant"
    Preparation ||--o{ LignePreparation : "composee de"
    Ingredient |o--o{ LignePreparation : "composant"
    Preparation |o--o{ LignePreparation : "sous-preparation"
    Menu ||--o{ MenuSection : "sections"
    MenuSection ||--o{ ChoixMenu : "choix"
    Plat ||--o{ ChoixMenu : "propose dans"
    Fournisseur ||--o{ Achat : "fournit"
    Achat ||--o{ LigneAchat : "lignes"
    Ingredient ||--o{ LigneAchat : "achete"
    Ingredient ||--o{ MouvementStock : "mouvements"
    LigneAchat |o--o{ MouvementStock : "origine entree"
    LigneCommande |o--o{ MouvementStock : "origine sortie"
    LigneInventaire |o--o{ MouvementStock : "origine ajustement"
    Perte |o--o{ MouvementStock : "origine perte"
    Ingredient ||--o{ Perte : "perte"
    Inventaire ||--o{ LigneInventaire : "lignes"
    Ingredient ||--o{ LigneInventaire : "compte"
    TableResto ||--o{ Commande : "accueille"
    Utilisateur ||--o{ Commande : "serveur"
    Commande ||--o{ LigneCommande : "lignes"
    Plat |o--o{ LigneCommande : "commande"
    Menu |o--o{ LigneCommande : "menu"
    LigneCommande |o--o{ LigneCommande : "menu-enfants"
```

## Les entités par domaine

### Carte
- **Categorie** : classe les plats (Entrées, Plats, Desserts, Boissons), avec un ordre d'affichage.
- **Plat** : nom, description, catégorie, prix de vente, disponibilité (cache recalculé au niveau 2), allergènes agrégés (cache, niveau 4). Sa recette est une liste de **LigneRecette**.
- **LigneRecette** : un composant (**ingrédient OU préparation**, exactement un) + quantité + unité.

### Préparations (récursif)
- **Preparation** : préparation de base réutilisable (sauce, pâte, fond…), avec un **rendement** (quantité produite par lot) et son unité. Composée de **LignePreparation**.
- **LignePreparation** : un composant (**ingrédient OU sous-préparation**) + quantité + unité → composition **récursive**.

### Stocks et traçabilité
- **Ingredient** : unité de base (g / ml / pièce), stock courant, seuil d'alerte, coût unitaire (PMP), code-barres (pour Open Food Facts), allergènes + indicateur « vérifiés ».
- **MouvementStock** : **grand livre** des stocks. Toute variation passe par un mouvement signé (entrée achat, sortie vente, perte, ajustement). L'origine référence la pièce concernée (achat / vente / perte / inventaire), ce qui assure une traçabilité complète.
- **Perte** : casse, péremption, erreur cuisine → génère un mouvement de type perte.
- **Inventaire** / **LigneInventaire** : stock théorique figé, stock compté, écart ; la clôture génère des ajustements.

### Menus
- **Menu** : offre composite à **prix fixe**, structurée en **MenuSection** (Entrée/Plat/Dessert…), chacune proposant un choix de plats via **ChoixMenu** (avec supplément éventuel). Un menu n'est **pas** un plat : il se déplie en lignes-enfants à la commande.

### Achats
- **Fournisseur** → **Achat** → **LigneAchat** (prix d'achat unitaire daté par l'achat). Chaque réception alimente le PMP de l'ingrédient et un mouvement d'entrée.

### Service
- **TableResto**, **Utilisateur** (serveur) → **Commande** → **LigneCommande**.
- **LigneCommande** : porte un plat **ou** un menu (lignes-enfants pour les plats choisis). Le **prix de vente et le coût matière sont figés au moment du service**, garantissant des marges historiques stables.

### Transversal
- **Utilisateur** : authentification + rôles (ROLE_SERVEUR, ROLE_CUISINE, ROLE_GERANT), exploités au niveau 3.
- **Unités** et **allergènes** sont des **enums PHP** (`App\Enum\Unite`, `App\Enum\Allergene`), pas des tables : chaque unité connaît sa dimension et son facteur de conversion vers l'unité de base.

## Choix structurants
1. **Préparations traitées comme des recettes** (non stockées) : à la vente, la consommation descend récursivement jusqu'aux ingrédients bruts, mise à l'échelle par le rendement. Simplicité et cohérence avec le calcul récursif demandé.
2. **Composant polymorphe en deux clés nullables** (ingrédient XOR préparation) sur `LigneRecette` et `LignePreparation`, plutôt qu'un héritage Doctrine : plus lisible et plus simple à maintenir.
3. **Coût matière au PMP** (prix moyen pondéré) sur l'ingrédient, recalculé à chaque achat.
4. **Allergènes en enum réglementaire (14) stocké en JSON** sur l'ingrédient, agrégé vers le plat.
5. **Montants décimaux** (`DECIMAL`) et calculs en `bcmath` pour éviter les erreurs de flottant sur les prix.

Voir aussi [DECISIONS.md](DECISIONS.md) pour les hypothèses datées et les réponses aux questions à trancher.
