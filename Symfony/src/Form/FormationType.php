<?php

namespace App\Form;

use App\Entity\Formation;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class FormationType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('idFormateur', IntegerType::class, [
                'label' => 'Id Formateur'
            ])
            ->add('dateFor', DateType::class, [
                'label' => 'Date Formation',
                'widget' => 'single_text'
            ])
            ->add('nomFor', TextType::class, [
                'label' => 'Nom Formation'
            ])
            ->add('numbrMaxPer', IntegerType::class, [
                'label' => 'Nombre Maximum Participants'
            ]);

    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Formation::class,
        ]);
    }
}
