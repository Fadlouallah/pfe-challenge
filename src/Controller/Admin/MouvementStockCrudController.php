<?php

namespace App\Controller\Admin;

use App\Entity\MouvementStock;
use App\Enum\TypeMouvement;
use EasyCorp\Bundle\EasyAdminBundle\Config\Action;
use EasyCorp\Bundle\EasyAdminBundle\Config\Actions;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

/**
 * Le grand livre des stocks est en lecture seule : les mouvements sont créés par
 * la logique métier (achats, ventes, pertes, inventaires), jamais à la main.
 */
class MouvementStockCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return MouvementStock::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Mouvement de stock')
            ->setEntityLabelInPlural('Mouvements de stock')
            ->setDefaultSort(['date' => 'DESC']);
    }

    public function configureActions(Actions $actions): Actions
    {
        return $actions
            ->disable(Action::NEW, Action::EDIT, Action::DELETE);
    }

    public function configureFields(string $pageName): iterable
    {
        $types = [];
        foreach (TypeMouvement::cases() as $t) {
            $types[$t->label()] = $t;
        }

        yield DateTimeField::new('date');
        yield AssociationField::new('ingredient');
        yield ChoiceField::new('type')->setChoices($types);
        yield NumberField::new('quantite')->setNumDecimals(3);
        yield NumberField::new('stockApres', 'Stock après')->setNumDecimals(3);
        yield TextField::new('commentaire')->hideOnIndex();
    }
}
