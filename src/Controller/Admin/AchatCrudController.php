<?php

namespace App\Controller\Admin;

use App\Entity\Achat;
use App\Form\LigneAchatType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class AchatCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Achat::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Achat')
            ->setEntityLabelInPlural('Achats')
            ->setDefaultSort(['dateAchat' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield AssociationField::new('fournisseur');
        yield DateTimeField::new('dateAchat', 'Date');
        yield TextField::new('reference', 'Référence')->setRequired(false);
        yield MoneyField::new('montantTotal', 'Montant total')->setCurrency('EUR')->setStoredAsCents(false)->hideOnForm();
        yield CollectionField::new('lignes', 'Lignes d\'achat')
            ->setEntryType(LigneAchatType::class)
            ->setFormTypeOption('by_reference', false)
            ->onlyOnForms();
    }
}
