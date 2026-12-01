<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\LigneRecette;
use App\Entity\Preparation;
use App\Enum\Unite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LigneRecetteType extends AbstractType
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
            ->add('preparation', EntityType::class, [
                'class' => Preparation::class,
                'choice_label' => 'nom',
                'required' => false,
                'placeholder' => '— ou Préparation —',
            ])
            ->add('quantite', NumberType::class, ['scale' => 3])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'choice_label' => fn (Unite $u) => $u->label(),
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LigneRecette::class]);
    }
}
