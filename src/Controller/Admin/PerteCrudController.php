<?php

namespace App\Controller\Admin;

use App\Entity\Perte;
use App\Enum\MotifPerte;
use App\Enum\Unite;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\NumberField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class PerteCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Perte::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Perte')
            ->setEntityLabelInPlural('Pertes')
            ->setDefaultSort(['date' => 'DESC']);
    }

    public function configureFields(string $pageName): iterable
    {
        $unites = [];
        foreach (Unite::cases() as $u) {
            $unites[$u->label()] = $u;
        }
        $motifs = [];
        foreach (MotifPerte::cases() as $m) {
            $motifs[$m->label()] = $m;
        }

        yield DateTimeField::new('date');
        yield AssociationField::new('ingredient');
        yield NumberField::new('quantite')->setNumDecimals(3);
        yield ChoiceField::new('unite')->setChoices($unites);
        yield ChoiceField::new('motif')->setChoices($motifs);
        yield AssociationField::new('utilisateur')->setRequired(false)->hideOnIndex();
        yield TextField::new('commentaire')->hideOnIndex()->setRequired(false);
    }
}
