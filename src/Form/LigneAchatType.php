<?php

namespace App\Form;

use App\Entity\Ingredient;
use App\Entity\LigneAchat;
use App\Enum\Unite;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EnumType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class LigneAchatType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('ingredient', EntityType::class, [
                'class' => Ingredient::class,
                'choice_label' => 'nom',
            ])
            ->add('quantite', NumberType::class, ['scale' => 3])
            ->add('unite', EnumType::class, [
                'class' => Unite::class,
                'choice_label' => fn (Unite $u) => $u->label(),
            ])
            ->add('prixUnitaire', NumberType::class, ['scale' => 4, 'label' => 'Prix unitaire (€)']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => LigneAchat::class]);
    }
}
