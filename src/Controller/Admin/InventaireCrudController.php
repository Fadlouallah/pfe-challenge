<?php

namespace App\Controller\Admin;

use App\Entity\Inventaire;
use App\Enum\StatutInventaire;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;

class InventaireCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Inventaire::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Inventaire')
            ->setEntityLabelInPlural('Inventaires')
            ->setDefaultSort(['dateInventaire' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $statuts = [];
        foreach (StatutInventaire::cases() as $s) {
            $statuts[$s->label()] = $s;
        }

        yield DateTimeField::new('dateInventaire', 'Date');
        yield ChoiceField::new('statut')->setChoices($statuts);
        yield AssociationField::new('utilisateur')->setRequired(false);
    }
}
