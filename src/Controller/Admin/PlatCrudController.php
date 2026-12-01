<?php

namespace App\Controller\Admin;

use App\Entity\Plat;
use App\Form\LigneRecetteType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\MoneyField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class PlatCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Plat::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Plat')
            ->setEntityLabelInPlural('Plats')
            ->setDefaultSort(['nom' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('nom');
        yield AssociationField::new('categorie', 'Catégorie');
        yield MoneyField::new('prixVente', 'Prix de vente')->setCurrency('EUR')->setStoredAsCents(false);
        yield BooleanField::new('disponible')->setDisabled()->hideOnForm();
        yield BooleanField::new('allergenesVerifies', 'Allergènes vérifiés')->hideOnIndex();
        yield BooleanField::new('actif');
        yield TextareaField::new('description')->hideOnIndex()->setRequired(false);
        yield CollectionField::new('lignesRecette', 'Recette')
            ->setEntryType(LigneRecetteType::class)
            ->setFormTypeOption('by_reference', false)
            ->onlyOnForms();
    }
}
