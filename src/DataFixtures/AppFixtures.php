<?php

namespace App\DataFixtures;

use App\Entity\Achat;
use App\Entity\Categorie;
use App\Entity\ChoixMenu;
use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Entity\Ingredient;
use App\Entity\LigneAchat;
use App\Entity\LigneCommande;
use App\Entity\LignePreparation;
use App\Entity\LigneRecette;
use App\Entity\Menu;
use App\Entity\MenuSection;
use App\Entity\MouvementStock;
use App\Entity\Plat;
use App\Entity\Preparation;
use App\Entity\TableResto;
use App\Entity\Utilisateur;
use App\Enum\Allergene;
use App\Enum\StatutCommande;
use App\Enum\StatutLigneCommande;
use App\Enum\TypeMouvement;
use App\Enum\Unite;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    /** @var array<string, Ingredient> */
    private array $ing = [];
    /** @var array<string, Preparation> */
    private array $prep = [];
    /** @var array<int, float> stock à la main par ingrédient (spl_object_id) */
    private array $onHand = [];
    /** @var array<int, float> valeur du stock par ingrédient (pour le PMP) */
    private array $valueOnHand = [];
    /** @var array<string, float> coût de référence (catalogue) par nom d'ingrédient */
    private array $coutCatalogue = [];

    public function __construct(private readonly UserPasswordHasherInterface $hasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        $faker = \Faker\Factory::create('fr_FR');
        $faker->seed(2026);

        $categories = $this->chargerCategories($manager);
        $this->chargerIngredients($manager);
        $fournisseurs = $this->chargerFournisseurs($manager);
        $this->chargerAchats($manager, $fournisseurs, $faker);
        $this->chargerPreparations($manager);
        $plats = $this->chargerPlats($manager, $categories);
        $this->chargerMenus($manager, $plats);
        $tables = $this->chargerTables($manager);
        $utilisateurs = $this->chargerUtilisateurs($manager);
        $this->chargerCommandes($manager, $plats, $tables, $utilisateurs, $faker);
        $this->finaliserStocks();

        $manager->flush();
    }

    /** @return array<string, Categorie> */
    private function chargerCategories(ObjectManager $manager): array
    {
        $data = ['Entrées' => 1, 'Plats' => 2, 'Desserts' => 3, 'Boissons' => 4];
        $categories = [];
        foreach ($data as $nom => $ordre) {
            $c = (new Categorie())->setNom($nom)->setOrdre($ordre);
            $manager->persist($c);
            $categories[$nom] = $c;
        }

        return $categories;
    }

    private function chargerIngredients(ObjectManager $manager): void
    {
        // [nom, unité de base, coût €/unité de base, allergènes]
        $catalogue = [
            ['Tomate', Unite::G, 0.0030, []],
            ['Oignon', Unite::G, 0.0018, []],
            ['Ail', Unite::G, 0.0090, []],
            ['Carotte', Unite::G, 0.0016, []],
            ['Pomme de terre', Unite::G, 0.0012, []],
            ['Courgette', Unite::G, 0.0028, []],
            ['Aubergine', Unite::G, 0.0032, []],
            ['Poivron', Unite::G, 0.0040, []],
            ['Champignon de Paris', Unite::G, 0.0060, []],
            ['Salade verte', Unite::G, 0.0045, []],
            ['Épinard', Unite::G, 0.0050, []],
            ['Haricot vert', Unite::G, 0.0055, []],
            ['Brocoli', Unite::G, 0.0048, []],
            ['Échalote', Unite::G, 0.0075, []],
            ['Basilic', Unite::G, 0.0400, []],
            ['Persil', Unite::G, 0.0300, []],
            ['Thym', Unite::G, 0.0500, []],
            ['Citron', Unite::PIECE, 0.3500, []],
            ['Pomme', Unite::PIECE, 0.4000, []],
            ['Orange', Unite::PIECE, 0.4500, []],
            ['Banane', Unite::PIECE, 0.3000, []],
            ['Steak de bœuf', Unite::G, 0.0220, []],
            ['Filet de poulet', Unite::G, 0.0120, []],
            ['Échine de porc', Unite::G, 0.0110, []],
            ['Agneau', Unite::G, 0.0250, []],
            ['Saumon', Unite::G, 0.0260, [Allergene::POISSON]],
            ['Thon', Unite::G, 0.0240, [Allergene::POISSON]],
            ['Crevette', Unite::G, 0.0300, [Allergene::CRUSTACES]],
            ['Moule', Unite::G, 0.0090, [Allergene::MOLLUSQUES]],
            ['Beurre', Unite::G, 0.0090, [Allergene::LAIT]],
            ['Crème fraîche', Unite::ML, 0.0040, [Allergene::LAIT]],
            ['Lait', Unite::ML, 0.0012, [Allergene::LAIT]],
            ['Parmesan', Unite::G, 0.0250, [Allergene::LAIT]],
            ['Mozzarella', Unite::G, 0.0110, [Allergene::LAIT]],
            ['Œuf', Unite::PIECE, 0.3000, [Allergene::OEUFS]],
            ['Farine', Unite::G, 0.0010, [Allergene::GLUTEN]],
            ['Sucre', Unite::G, 0.0012, []],
            ['Sel', Unite::G, 0.0008, []],
            ['Poivre', Unite::G, 0.0200, []],
            ['Riz', Unite::G, 0.0020, []],
            ['Pâtes', Unite::G, 0.0018, [Allergene::GLUTEN]],
            ['Huile d\'olive', Unite::ML, 0.0080, []],
            ['Vinaigre balsamique', Unite::ML, 0.0060, [Allergene::SULFITES]],
            ['Moutarde', Unite::G, 0.0050, [Allergene::MOUTARDE]],
            ['Sauce soja', Unite::ML, 0.0070, [Allergene::SOJA, Allergene::GLUTEN]],
            ['Miel', Unite::G, 0.0120, []],
            ['Chocolat noir', Unite::G, 0.0150, [Allergene::SOJA]],
            ['Amandes', Unite::G, 0.0220, [Allergene::FRUITS_A_COQUE]],
            ['Noix', Unite::G, 0.0240, [Allergene::FRUITS_A_COQUE]],
            ['Pain', Unite::G, 0.0040, [Allergene::GLUTEN]],
        ];

        // Quelques ingrédients volontairement « non vérifiés » pour la démo allergènes (niveau 4).
        $nonVerifies = ['Sauce soja', 'Chocolat noir', 'Moutarde'];

        foreach ($catalogue as [$nom, $unite, $cout, $allergenes]) {
            $i = new Ingredient();
            $i->setNom($nom)
                ->setUniteBase($unite)
                ->setStockCourant('0')
                ->setCoutUnitaire('0')
                ->setAllergenes(array_map(static fn (Allergene $a) => $a->value, $allergenes))
                ->setAllergenesVerifies(!in_array($nom, $nonVerifies, true))
                ->setActif(true);
            $manager->persist($i);
            $this->ing[$nom] = $i;
            $this->coutCatalogue[$nom] = $cout;
            $this->onHand[spl_object_id($i)] = 0.0;
            $this->valueOnHand[spl_object_id($i)] = 0.0;
        }
    }

    /** @return array<int, Fournisseur> */
    private function chargerFournisseurs(ObjectManager $manager): array
    {
        $data = [
            ['Primeur du Marché', 'contact@primeur-marche.test', '05 24 00 11 22'],
            ['Boucherie Centrale', 'commandes@boucherie-centrale.test', '05 24 00 33 44'],
            ['Marée Fraîche', 'ventes@maree-fraiche.test', '05 24 00 55 66'],
            ['Crémerie des Halles', 'contact@cremerie-halles.test', '05 24 00 77 88'],
            ['Épicerie Grossiste Pro', 'pro@epicerie-grossiste.test', '05 24 00 99 00'],
        ];
        $fournisseurs = [];
        foreach ($data as [$nom, $email, $tel]) {
            $f = (new Fournisseur())->setNom($nom)->setEmail($email)->setTelephone($tel)->setActif(true);
            $manager->persist($f);
            $fournisseurs[] = $f;
        }

        return $fournisseurs;
    }

    /** @param array<int, Fournisseur> $fournisseurs */
    private function chargerAchats(ObjectManager $manager, array $fournisseurs, \Faker\Generator $faker): void
    {
        // Affectation d'un fournisseur à chaque ingrédient (round-robin).
        $noms = array_keys($this->ing);
        $affectation = [];
        foreach ($noms as $idx => $nom) {
            $affectation[$nom] = $fournisseurs[$idx % count($fournisseurs)];
        }

        // 2 tournées d'achat (il y a ~50 et ~25 jours), une commande par fournisseur et par tournée.
        foreach ([50, 25] as $tour => $joursAvant) {
            $date = new \DateTimeImmutable(sprintf('-%d days', $joursAvant));
            foreach ($fournisseurs as $f) {
                $achat = (new Achat())
                    ->setFournisseur($f)
                    ->setDateAchat($date)
                    ->setReference(sprintf('ACH-%s-%d', $date->format('ymd'), $f->getId() ?? random_int(10, 99)));

                $aDesLignes = false;
                foreach ($this->ing as $nom => $ingredient) {
                    if ($affectation[$nom] !== $f) {
                        continue;
                    }
                    $aDesLignes = true;
                    $qte = $this->quantiteAchat($ingredient->getUniteBase());
                    $prix = (float) $ingredient->getCoutUnitaire();
                    if ($prix <= 0.0) {
                        // coût de référence du catalogue, légèrement bruité d'une tournée à l'autre.
                        $prix = $this->coutReference($nom) * (0.95 + 0.1 * $tour);
                    }
                    $prix *= $faker->randomFloat(3, 0.95, 1.08);

                    $ligne = (new LigneAchat())
                        ->setIngredient($ingredient)
                        ->setQuantite($this->dec($qte, 3))
                        ->setUnite($ingredient->getUniteBase())
                        ->setPrixUnitaire($this->dec($prix, 4));
                    $achat->addLigne($ligne);
                    $manager->persist($ligne);

                    $this->entreeStock($manager, $ingredient, $qte, $prix, $date, 'Réception '.$achat->getReference(), $ligne);
                }

                if ($aDesLignes) {
                    $manager->persist($achat);
                }
            }
        }

        // Fige le PMP calculé sur chaque ingrédient.
        foreach ($this->ing as $ingredient) {
            $ingredient->setCoutUnitaire($this->dec($this->pmp($ingredient), 4));
        }
    }

    private function chargerPreparations(ObjectManager $manager): void
    {
        // nom => [uniteRendement, rendement, [ [composantNom, qte, unite], ... ]]
        $defs = [
            'Sauce tomate maison' => [Unite::G, 2000, [
                ['Tomate', 1500, Unite::G], ['Oignon', 150, Unite::G], ['Ail', 20, Unite::G],
                ['Huile d\'olive', 50, Unite::ML], ['Basilic', 10, Unite::G], ['Sel', 10, Unite::G],
            ]],
            'Pâte à pizza' => [Unite::G, 1200, [
                ['Farine', 700, Unite::G], ['Huile d\'olive', 30, Unite::ML], ['Sel', 15, Unite::G],
            ]],
            'Béchamel' => [Unite::ML, 1000, [
                ['Beurre', 80, Unite::G], ['Farine', 80, Unite::G], ['Lait', 1000, Unite::ML], ['Sel', 5, Unite::G],
            ]],
            'Vinaigrette' => [Unite::ML, 500, [
                ['Huile d\'olive', 350, Unite::ML], ['Vinaigre balsamique', 120, Unite::ML],
                ['Moutarde', 20, Unite::G], ['Sel', 5, Unite::G],
            ]],
            'Fond de légumes' => [Unite::ML, 1500, [
                ['Carotte', 200, Unite::G], ['Oignon', 200, Unite::G], ['Ail', 30, Unite::G], ['Thym', 10, Unite::G],
            ]],
            'Purée de pommes de terre' => [Unite::G, 1500, [
                ['Pomme de terre', 1200, Unite::G], ['Beurre', 100, Unite::G], ['Lait', 200, Unite::ML], ['Sel', 10, Unite::G],
            ]],
            'Crème pâtissière' => [Unite::ML, 1000, [
                ['Lait', 800, Unite::ML], ['Œuf', 4, Unite::PIECE], ['Sucre', 150, Unite::G], ['Farine', 60, Unite::G],
            ]],
        ];

        foreach ($defs as $nom => [$uniteRdt, $rendement, $lignes]) {
            $p = (new Preparation())
                ->setNom($nom)
                ->setUniteRendement($uniteRdt)
                ->setRendement($this->dec((float) $rendement, 3))
                ->setActif(true);
            foreach ($lignes as [$compNom, $qte, $unite]) {
                $l = (new LignePreparation())
                    ->setIngredient($this->ing[$compNom])
                    ->setQuantite($this->dec((float) $qte, 3))
                    ->setUnite($unite);
                $p->addLigne($l);
                $manager->persist($l);
            }
            $manager->persist($p);
            $this->prep[$nom] = $p;
        }
    }

    /**
     * @param array<string, Categorie> $categories
     * @return array<string, Plat>
     */
    private function chargerPlats(ObjectManager $manager, array $categories): array
    {
        // nom => [catégorie, prixVente, [ [composantNom, qte, unite], ... ]]
        $defs = [
            // Entrées
            'Salade César' => ['Entrées', 9.50, [
                ['Salade verte', 150, Unite::G], ['Filet de poulet', 120, Unite::G], ['Parmesan', 30, Unite::G],
                ['Pain', 40, Unite::G], ['Vinaigrette', 40, Unite::ML],
            ]],
            'Soupe à l\'oignon' => ['Entrées', 7.50, [
                ['Oignon', 250, Unite::G], ['Beurre', 20, Unite::G], ['Pain', 50, Unite::G],
                ['Parmesan', 40, Unite::G], ['Fond de légumes', 300, Unite::ML],
            ]],
            'Bruschetta tomate-basilic' => ['Entrées', 8.00, [
                ['Pain', 120, Unite::G], ['Sauce tomate maison', 120, Unite::G], ['Basilic', 8, Unite::G], ['Huile d\'olive', 15, Unite::ML],
            ]],
            'Velouté de courgette' => ['Entrées', 7.00, [
                ['Courgette', 300, Unite::G], ['Crème fraîche', 50, Unite::ML], ['Oignon', 60, Unite::G], ['Fond de légumes', 250, Unite::ML],
            ]],
            // Plats
            'Pizza Margherita' => ['Plats', 11.00, [
                ['Pâte à pizza', 250, Unite::G], ['Sauce tomate maison', 150, Unite::G], ['Mozzarella', 125, Unite::G], ['Basilic', 6, Unite::G],
            ]],
            'Pizza Regina' => ['Plats', 13.00, [
                ['Pâte à pizza', 250, Unite::G], ['Sauce tomate maison', 150, Unite::G], ['Mozzarella', 125, Unite::G],
                ['Champignon de Paris', 80, Unite::G], ['Filet de poulet', 90, Unite::G],
            ]],
            'Steak frites' => ['Plats', 16.50, [
                ['Steak de bœuf', 200, Unite::G], ['Pomme de terre', 300, Unite::G], ['Beurre', 15, Unite::G],
            ]],
            'Poulet rôti & purée' => ['Plats', 14.50, [
                ['Filet de poulet', 220, Unite::G], ['Purée de pommes de terre', 250, Unite::G], ['Thym', 3, Unite::G],
            ]],
            'Saumon grillé' => ['Plats', 18.00, [
                ['Saumon', 200, Unite::G], ['Courgette', 150, Unite::G], ['Citron', 1, Unite::PIECE], ['Huile d\'olive', 15, Unite::ML],
            ]],
            'Pâtes bolognaise' => ['Plats', 12.50, [
                ['Pâtes', 180, Unite::G], ['Sauce tomate maison', 150, Unite::G], ['Steak de bœuf', 120, Unite::G], ['Parmesan', 25, Unite::G],
            ]],
            'Pâtes carbonara' => ['Plats', 12.00, [
                ['Pâtes', 180, Unite::G], ['Œuf', 2, Unite::PIECE], ['Crème fraîche', 80, Unite::ML], ['Parmesan', 30, Unite::G], ['Échine de porc', 80, Unite::G],
            ]],
            'Risotto aux champignons' => ['Plats', 13.50, [
                ['Riz', 160, Unite::G], ['Champignon de Paris', 150, Unite::G], ['Oignon', 50, Unite::G], ['Parmesan', 40, Unite::G], ['Crème fraîche', 60, Unite::ML],
            ]],
            'Burger maison' => ['Plats', 14.00, [
                ['Pain', 120, Unite::G], ['Steak de bœuf', 150, Unite::G], ['Mozzarella', 40, Unite::G], ['Salade verte', 30, Unite::G], ['Tomate', 50, Unite::G],
            ]],
            'Moules marinières' => ['Plats', 15.00, [
                ['Moule', 500, Unite::G], ['Oignon', 60, Unite::G], ['Crème fraîche', 50, Unite::ML], ['Persil', 10, Unite::G],
            ]],
            'Curry de crevettes' => ['Plats', 17.00, [
                ['Crevette', 180, Unite::G], ['Riz', 150, Unite::G], ['Crème fraîche', 80, Unite::ML], ['Oignon', 50, Unite::G],
            ]],
            // Desserts
            'Mousse au chocolat' => ['Desserts', 6.00, [
                ['Chocolat noir', 100, Unite::G], ['Œuf', 3, Unite::PIECE], ['Sucre', 40, Unite::G],
            ]],
            'Fondant au chocolat' => ['Desserts', 6.50, [
                ['Chocolat noir', 120, Unite::G], ['Beurre', 80, Unite::G], ['Œuf', 2, Unite::PIECE], ['Farine', 40, Unite::G], ['Sucre', 60, Unite::G],
            ]],
            'Tarte aux pommes' => ['Desserts', 6.00, [
                ['Pomme', 3, Unite::PIECE], ['Farine', 120, Unite::G], ['Beurre', 80, Unite::G], ['Sucre', 50, Unite::G], ['Crème pâtissière', 150, Unite::ML],
            ]],
            'Salade de fruits' => ['Desserts', 5.50, [
                ['Pomme', 1, Unite::PIECE], ['Orange', 1, Unite::PIECE], ['Banane', 1, Unite::PIECE], ['Miel', 15, Unite::G],
            ]],
            // Boissons
            'Citronnade maison' => ['Boissons', 4.00, [
                ['Citron', 2, Unite::PIECE], ['Sucre', 30, Unite::G],
            ]],
        ];

        $plats = [];
        foreach ($defs as $nom => [$cat, $prix, $lignes]) {
            $plat = (new Plat())
                ->setNom($nom)
                ->setCategorie($categories[$cat])
                ->setPrixVente($this->dec((float) $prix, 2))
                ->setActif(true)
                ->setDisponible(true);
            foreach ($lignes as [$compNom, $qte, $unite]) {
                $composant = $this->ing[$compNom] ?? $this->prep[$compNom] ?? null;
                if ($composant === null) {
                    continue;
                }
                $l = new LigneRecette();
                if ($composant instanceof Ingredient) {
                    $l->setIngredient($composant);
                } else {
                    $l->setPreparation($composant);
                }
                $l->setQuantite($this->dec((float) $qte, 3))->setUnite($unite);
                $plat->addLigneRecette($l);
                $manager->persist($l);
            }

            // Agrégation des allergènes + indicateur « vérifiés ».
            $acc = [];
            $this->expanserPlat($plat, 1.0, $acc);
            $allergenes = [];
            $verifies = true;
            foreach ($acc as $id => $qteBase) {
                $ingredient = $this->ingredientParId($id);
                foreach ($ingredient->getAllergenes() as $a) {
                    $allergenes[$a] = true;
                }
                $verifies = $verifies && $ingredient->isAllergenesVerifies();
            }
            $plat->setAllergenesCalcules(array_keys($allergenes));
            $plat->setAllergenesVerifies($verifies);

            $manager->persist($plat);
            $plats[$nom] = $plat;
        }

        return $plats;
    }

    /** @param array<string, Plat> $plats */
    private function chargerMenus(ObjectManager $manager, array $plats): void
    {
        $menu = (new Menu())->setNom('Menu du jour')->setPrix($this->dec(22.0, 2))->setActif(true);
        $sections = [
            ['Entrée au choix', 1, ['Salade César', 'Velouté de courgette', 'Bruschetta tomate-basilic']],
            ['Plat au choix', 2, ['Steak frites', 'Pâtes bolognaise', 'Saumon grillé', 'Risotto aux champignons']],
            ['Dessert au choix', 3, ['Mousse au chocolat', 'Tarte aux pommes', 'Salade de fruits']],
        ];
        foreach ($sections as [$libelle, $ordre, $choix]) {
            $section = (new MenuSection())->setLibelle($libelle)->setOrdre($ordre);
            foreach ($choix as $nomPlat) {
                $supplement = $nomPlat === 'Saumon grillé' ? 3.0 : 0.0;
                $c = (new ChoixMenu())->setPlat($plats[$nomPlat])->setSupplement($this->dec($supplement, 2));
                $section->addChoix($c);
                $manager->persist($c);
            }
            $menu->addSection($section);
            $manager->persist($section);
        }
        $manager->persist($menu);

        $menuEnfant = (new Menu())->setNom('Menu Enfant')->setPrix($this->dec(10.0, 2))->setActif(true);
        $sEnfant = [
            ['Plat au choix', 1, ['Pizza Margherita', 'Pâtes bolognaise']],
            ['Dessert au choix', 2, ['Salade de fruits', 'Mousse au chocolat']],
        ];
        foreach ($sEnfant as [$libelle, $ordre, $choix]) {
            $section = (new MenuSection())->setLibelle($libelle)->setOrdre($ordre);
            foreach ($choix as $nomPlat) {
                $c = (new ChoixMenu())->setPlat($plats[$nomPlat])->setSupplement($this->dec(0.0, 2));
                $section->addChoix($c);
                $manager->persist($c);
            }
            $menuEnfant->addSection($section);
            $manager->persist($section);
        }
        $manager->persist($menuEnfant);
    }

    /** @return array<int, TableResto> */
    private function chargerTables(ObjectManager $manager): array
    {
        $tables = [];
        for ($n = 1; $n <= 12; ++$n) {
            $t = (new TableResto())->setNumero((string) $n)->setCapacite(2 + ($n % 3) * 2);
            $manager->persist($t);
            $tables[] = $t;
        }

        return $tables;
    }

    /** @return array<string, Utilisateur> */
    private function chargerUtilisateurs(ObjectManager $manager): array
    {
        $data = [
            ['gerant@resto.test', ['ROLE_GERANT'], 'Martin', 'Sophie'],
            ['cuisine@resto.test', ['ROLE_CUISINE'], 'Bernard', 'Karim'],
            ['serveur@resto.test', ['ROLE_SERVEUR'], 'Dubois', 'Léa'],
            ['serveur2@resto.test', ['ROLE_SERVEUR'], 'Moreau', 'Hugo'],
        ];
        $users = [];
        foreach ($data as [$email, $roles, $nom, $prenom]) {
            $u = (new Utilisateur())->setEmail($email)->setRoles($roles)->setNom($nom)->setPrenom($prenom)->setActif(true);
            $u->setPassword($this->hasher->hashPassword($u, 'password'));
            $manager->persist($u);
            $users[$email] = $u;
        }

        return $users;
    }

    /**
     * @param array<string, Plat> $plats
     * @param array<int, TableResto> $tables
     * @param array<string, Utilisateur> $utilisateurs
     */
    private function chargerCommandes(ObjectManager $manager, array $plats, array $tables, array $utilisateurs, \Faker\Generator $faker): void
    {
        $serveurs = [$utilisateurs['serveur@resto.test'], $utilisateurs['serveur2@resto.test']];
        $platsListe = array_values($plats);
        $platsPopulaires = [ // pondération simple pour des « best-sellers » crédibles
            'Pizza Margherita', 'Steak frites', 'Burger maison', 'Pâtes bolognaise', 'Pizza Regina',
        ];

        // Coût matière figé par plat (calculé sur le PMP courant).
        $coutPlat = [];
        foreach ($plats as $nom => $plat) {
            $coutPlat[$nom] = $this->coutMatierePlat($plat);
        }

        $numero = 1;
        for ($j = 0; $j < 90; ++$j) {
            $date = \DateTimeImmutable::createFromMutable($faker->dateTimeBetween('-28 days', '-1 hour'));
            $commande = (new Commande())
                ->setNumero(sprintf('CMD-%04d', $numero++))
                ->setTable($faker->randomElement($tables))
                ->setServeur($faker->randomElement($serveurs))
                ->setStatut(StatutCommande::PAYEE)
                ->setDateOuverture($date)
                ->setDateService($date->modify('+35 minutes'));

            $nbLignes = $faker->numberBetween(1, 4);
            /** @var array<int, float> $consommation */
            $consommation = [];
            for ($k = 0; $k < $nbLignes; ++$k) {
                $nomPlat = $faker->boolean(55)
                    ? $faker->randomElement($platsPopulaires)
                    : $faker->randomElement(array_keys($plats));
                $plat = $plats[$nomPlat];
                $qte = $faker->numberBetween(1, 2);

                $ligne = (new LigneCommande())
                    ->setPlat($plat)
                    ->setQuantite($qte)
                    ->setStatutLigne(StatutLigneCommande::SERVI)
                    ->setPrixVenteUnitaire($plat->getPrixVente())
                    ->setCoutMatiereUnitaire($this->dec($coutPlat[$nomPlat], 4));
                $commande->addLigne($ligne);
                $manager->persist($ligne);

                $acc = [];
                $this->expanserPlat($plat, (float) $qte, $acc);
                foreach ($acc as $id => $qteBase) {
                    $consommation[$id] = ($consommation[$id] ?? 0.0) + $qteBase;
                }
            }

            // Un mouvement de sortie agrégé par ingrédient consommé.
            foreach ($consommation as $id => $qteBase) {
                $ingredient = $this->ingredientParId($id);
                $this->sortieStock($manager, $ingredient, $qteBase, $date->modify('+35 minutes'), 'Vente '.$commande->getNumero(), null);
            }

            $manager->persist($commande);
        }
    }

    private function finaliserStocks(): void
    {
        // Stock final = solde du grand livre. On fixe aussi un seuil d'alerte,
        // et on force quelques ingrédients sous le seuil pour la démo réapprovisionnement.
        $sousSeuil = ['Basilic', 'Crème fraîche', 'Parmesan', 'Saumon', 'Moule', 'Beurre'];
        foreach ($this->ing as $nom => $ingredient) {
            $stock = $this->onHand[spl_object_id($ingredient)];
            $ingredient->setStockCourant($this->dec(max(0.0, $stock), 3));
            if (in_array($nom, $sousSeuil, true)) {
                $ingredient->setSeuilAlerte($this->dec($stock * 1.25 + 1, 3));
            } else {
                $ingredient->setSeuilAlerte($this->dec($stock * 0.2, 3));
            }
        }
    }

    // ---------------------------------------------------------------------
    // Helpers stock / coût / expansion récursive
    // ---------------------------------------------------------------------

    private function entreeStock(ObjectManager $manager, Ingredient $ingredient, float $qteBase, float $prixParBase, \DateTimeImmutable $date, string $commentaire, LigneAchat $ligne): void
    {
        $id = spl_object_id($ingredient);
        $this->onHand[$id] += $qteBase;
        $this->valueOnHand[$id] += $qteBase * $prixParBase;

        $m = (new MouvementStock())
            ->setIngredient($ingredient)
            ->setType(TypeMouvement::ENTREE_ACHAT)
            ->setQuantite($this->dec($qteBase, 3))
            ->setStockApres($this->dec($this->onHand[$id], 3))
            ->setDate($date)
            ->setCommentaire($commentaire)
            ->setLigneAchat($ligne);
        $manager->persist($m);
    }

    private function sortieStock(ObjectManager $manager, Ingredient $ingredient, float $qteBase, \DateTimeImmutable $date, string $commentaire, ?LigneCommande $ligne): void
    {
        $id = spl_object_id($ingredient);
        $this->onHand[$id] -= $qteBase;

        $m = (new MouvementStock())
            ->setIngredient($ingredient)
            ->setType(TypeMouvement::SORTIE_VENTE)
            ->setQuantite($this->dec(-$qteBase, 3))
            ->setStockApres($this->dec($this->onHand[$id], 3))
            ->setDate($date)
            ->setCommentaire($commentaire)
            ->setLigneCommande($ligne);
        $manager->persist($m);
    }

    private function pmp(Ingredient $ingredient): float
    {
        $id = spl_object_id($ingredient);
        $q = $this->onHand[$id];

        return $q > 0 ? $this->valueOnHand[$id] / $q : $this->coutReference($ingredient->getNom());
    }

    /**
     * Développe un plat en consommation d'ingrédients bruts (unité de base),
     * de façon récursive à travers les préparations.
     * @param array<int, float> $acc  accumulateur [spl_object_id(ingredient) => qté base]
     */
    private function expanserPlat(Plat $plat, float $facteur, array &$acc): void
    {
        foreach ($plat->getLignesRecette() as $ligne) {
            $qteBase = (float) $ligne->getQuantite() * $ligne->getUnite()->facteurVersBase() * $facteur;
            if ($ligne->getIngredient() !== null) {
                $acc[spl_object_id($ligne->getIngredient())] = ($acc[spl_object_id($ligne->getIngredient())] ?? 0.0) + $qteBase;
            } elseif ($ligne->getPreparation() !== null) {
                $this->expanserPreparation($ligne->getPreparation(), $qteBase, $acc);
            }
        }
    }

    /** @param array<int, float> $acc */
    private function expanserPreparation(Preparation $prep, float $qteBaseDemandee, array &$acc): void
    {
        $rendementBase = (float) $prep->getRendement() * $prep->getUniteRendement()->facteurVersBase();
        if ($rendementBase <= 0) {
            return;
        }
        $ratio = $qteBaseDemandee / $rendementBase;
        foreach ($prep->getLignes() as $ligne) {
            $qteBase = (float) $ligne->getQuantite() * $ligne->getUnite()->facteurVersBase() * $ratio;
            if ($ligne->getIngredient() !== null) {
                $acc[spl_object_id($ligne->getIngredient())] = ($acc[spl_object_id($ligne->getIngredient())] ?? 0.0) + $qteBase;
            } elseif ($ligne->getPreparationEnfant() !== null) {
                $this->expanserPreparation($ligne->getPreparationEnfant(), $qteBase, $acc);
            }
        }
    }

    private function coutMatierePlat(Plat $plat): float
    {
        $acc = [];
        $this->expanserPlat($plat, 1.0, $acc);
        $cout = 0.0;
        foreach ($acc as $id => $qteBase) {
            $cout += $qteBase * (float) $this->ingredientParId($id)->getCoutUnitaire();
        }

        return $cout;
    }

    private function ingredientParId(int $splId): Ingredient
    {
        foreach ($this->ing as $ingredient) {
            if (spl_object_id($ingredient) === $splId) {
                return $ingredient;
            }
        }
        throw new \RuntimeException('Ingrédient introuvable pour l\'identifiant '.$splId);
    }

    private function quantiteAchat(Unite $uniteBase): float
    {
        return match ($uniteBase) {
            Unite::PIECE => (float) random_int(150, 400),
            Unite::ML => (float) random_int(20000, 40000),
            default => (float) random_int(30000, 70000),
        };
    }

    private function coutReference(string $nom): float
    {
        return $this->coutCatalogue[$nom] ?? 0.01;
    }

    private function dec(float $valeur, int $scale): string
    {
        return number_format($valeur, $scale, '.', '');
    }
}
