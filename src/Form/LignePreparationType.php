<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\LignePreparation;
use App\Entity\Preparation;
use App\Enum\Unite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LignePreparationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => '— Ingrédient —',
            ])
            ->add('preparationEnfant', EntityType::class, [
                'class' => Preparation::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => '— ou Sous-préparation —',
            ])
            ->add('quantite', NumberType::class, ['scale' => 3])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'choice_label' => fn (Unite $u) => $u->label(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LignePreparation::class]);
    }
}
