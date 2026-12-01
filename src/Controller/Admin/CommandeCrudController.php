<?php

namespace App\Controller\Admin;

use App\Entity\Commande;
use App\Enum\StatutCommande;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class CommandeCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Commande::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Commande')
            ->setEntityLabelInPlural('Commandes')
            ->setDefaultSort(['dateOuverture' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $statuts = [];
        foreach (StatutCommande::cases() as $s) {
            $statuts[$s->label()] = $s;
        }

        yield TextField::new('numero', 'N°');
        yield AssociationField::new('table');
        yield AssociationField::new('serveur');
        yield ChoiceField::new('statut')->setChoices($statuts);
        yield DateTimeField::new('dateOuverture', 'Ouverture');
        yield DateTimeField::new('dateService', 'Service')->hideOnIndex()->setRequired(false);
        yield MoneyField::new('total')->setCurrency('EUR')->setStoredAsCents(false)->hideOnForm();
    }
}
