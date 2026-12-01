<?php

namespace App\Controller\Admin;

use App\Entity\TableResto;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class TableRestoCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return TableResto::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Table')
            ->setEntityLabelInPlural('Tables')
            ->setDefaultSort(['numero' => 'ASC']);
    }

    public function configureFields(string $pageName): iterable
    {
        yield TextField::new('numero', 'Numéro');
        yield IntegerField::new('capacite', 'Capacité')->setRequired(false);
    }
}
