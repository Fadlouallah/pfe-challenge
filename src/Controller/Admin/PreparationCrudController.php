<?php

namespace App\Controller\Admin;

use App\Entity\Preparation;
use App\Enum\Unite;
use App\Form\LignePreparationType;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\CollectionField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class PreparationCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Preparation::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Préparation')
            ->setEntityLabelInPlural('Préparations')
            ->setDefaultSort(['nom' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $unites = [];
        foreach (Unite::cases() as $u) {
            $unites[$u->label()] = $u;
        }

        yield TextField::new('nom');
        yield ChoiceField::new('uniteRendement', 'Unité de rendement')->setChoices($unites);
        yield NumberField::new('rendement')->setNumDecimals(3);
        yield BooleanField::new('actif');
        yield CollectionField::new('lignes', 'Composition')
            ->setEntryType(LignePreparationType::class)
            ->setFormTypeOption('by_reference', false)
            ->onlyOnForms();
    }
}
