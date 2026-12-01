<?php

namespace App\Controller\Admin;

use App\Entity\Ingredient;
use App\Enum\Allergene;
use App\Enum\Unite;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\BooleanField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class IngredientCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Ingredient::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Ingrédient')
            ->setEntityLabelInPlural('Ingrédients')
            ->setDefaultSort(['nom' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $unites = [];
        foreach (Unite::cases() as $u) {
            $unites[$u->label()] = $u;
        }
        $allergenes = [];
        foreach (Allergene::cases() as $a) {
            $allergenes[$a->label()] = $a->value;
        }

        yield TextField::new('nom');
        yield ChoiceField::new('uniteBase', 'Unité de base')->setChoices($unites);
        yield NumberField::new('stockCourant', 'Stock courant')->setNumDecimals(3);
        yield NumberField::new('seuilAlerte', 'Seuil d\'alerte')->setNumDecimals(3);
        yield NumberField::new('coutUnitaire', 'Coût unitaire (€)')->setNumDecimals(4);
        yield TextField::new('codeBarres', 'Code-barres')->hideOnIndex();
        yield ChoiceField::new('allergenes')->setChoices($allergenes)->allowMultipleChoices()->renderExpanded(false)->hideOnIndex();
        yield BooleanField::new('allergenesVerifies', 'Allergènes vérifiés');
        yield BooleanField::new('actif');
    }
}
