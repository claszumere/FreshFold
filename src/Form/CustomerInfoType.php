<?php

namespace App\Form;

use App\Entity\CustomerInfo;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class CustomerInfoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('phone', TextType::class, [
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded', 'placeholder' => '09XX XXX XXXX']
            ])
            ->add('address', TextType::class, [
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded', 'placeholder' => 'Street Address']
            ])
            ->add('city', TextType::class, [
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded', 'placeholder' => 'City']
            ])
            ->add('zipCode', TextType::class, [
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded', 'placeholder' => 'ZIP Code']
            ])
            ->add('notes', TextareaType::class, [
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded', 'rows' => 3, 'placeholder' => 'Special instructions or notes']
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CustomerInfo::class,
        ]);
    }
}