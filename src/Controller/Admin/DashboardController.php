<?php

namespace App\Controller\Admin;

use App\Entity\Achat;
use App\Entity\Categorie;
use App\Entity\Commande;
use App\Entity\Fournisseur;
use App\Entity\Ingredient;
use App\Entity\Inventaire;
use App\Entity\Menu;
use App\Entity\MouvementStock;
use App\Entity\Perte;
use App\Entity\Plat;
use App\Entity\Preparation;
use App\Entity\TableResto;
use App\Entity\Utilisateur;
use App\Repository\IngredientRepository;
use Doctrine\ORM\EntityManagerInterface;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly EntityManagerInterface $em,
    ) {
    }

    public function index(): Response
    {
        $stats = [
            'plats' => $this->em->getRepository(Plat::class)->count([]),
            'ingredients' => $this->em->getRepository(Ingredient::class)->count([]),
            'sousSeuil' => count($this->ingredients->findSousSeuil()),
            'commandes' => $this->em->getRepository(Commande::class)->count([]),
            'fournisseurs' => $this->em->getRepository(Fournisseur::class)->count([]),
            'menus' => $this->em->getRepository(Menu::class)->count([]),
        ];

        return $this->render('admin/dashboard.html.twig', ['stats' => $stats]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Restaurant — Administration')
            ->setFaviconPath('favicon.ico');
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');

        yield MenuItem::section('Carte');
        yield MenuItem::linkTo(PlatCrudController::class, 'Plats', 'fa fa-utensils');
        yield MenuItem::linkTo(CategorieCrudController::class, 'Catégories', 'fa fa-tags');
        yield MenuItem::linkTo(PreparationCrudController::class, 'Préparations', 'fa fa-blender');
        yield MenuItem::linkTo(MenuCrudController::class, 'Menus', 'fa fa-book-open');

        yield MenuItem::section('Stocks');
        yield MenuItem::linkTo(IngredientCrudController::class, 'Ingrédients', 'fa fa-carrot');
        yield MenuItem::linkTo(MouvementStockCrudController::class, 'Mouvements de stock', 'fa fa-right-left');
        yield MenuItem::linkTo(PerteCrudController::class, 'Pertes', 'fa fa-trash');
        yield MenuItem::linkTo(InventaireCrudController::class, 'Inventaires', 'fa fa-clipboard-list');

        yield MenuItem::section('Achats');
        yield MenuItem::linkTo(FournisseurCrudController::class, 'Fournisseurs', 'fa fa-truck');
        yield MenuItem::linkTo(AchatCrudController::class, 'Achats', 'fa fa-cart-shopping');

        yield MenuItem::section('Service');
        yield MenuItem::linkTo(CommandeCrudController::class, 'Commandes', 'fa fa-receipt');
        yield MenuItem::linkTo(TableRestoCrudController::class, 'Tables', 'fa fa-chair');

        yield MenuItem::section('Administration');
        yield MenuItem::linkTo(UtilisateurCrudController::class, 'Utilisateurs', 'fa fa-users');
    }
}
