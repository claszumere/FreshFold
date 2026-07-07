<?php

namespace App\Form;

use App\Entity\Booking;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BookingType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('customerName', TextType::class, [
                'attr' => ['class' => 'w-full p-2 border rounded']
            ])
            ->add('customerPhone', TextType::class, [
                'attr' => ['class' => 'w-full p-2 border rounded']
            ])
            ->add('serviceType', ChoiceType::class, [
                'choices' => [
                    'Wash Only' => 'wash',
                    'Dry Only' => 'dry',
                    'Wash & Dry' => 'wash_dry',
                    'Wash, Dry & Fold' => 'wash_dry_fold',
                ],
                'attr' => ['class' => 'w-full p-2 border rounded']
            ])
            ->add('weight', NumberType::class, [
                'attr' => ['class' => 'w-full p-2 border rounded', 'step' => '0.1']
            ])
            ->add('pickupDate', DateTimeType::class, [
                'widget' => 'single_text',
                'required' => false,
                'attr' => ['class' => 'w-full p-2 border rounded']
            ]);

        // Only show these fields for staff/admin
        if (!$options['is_customer']) {
            $builder
                ->add('totalPrice', NumberType::class, [
                    'attr' => ['class' => 'w-full p-2 border rounded', 'step' => '0.01']
                ])
                ->add('status', ChoiceType::class, [
                    'choices' => [
                        'Pending' => 'pending',
                        'Processing' => 'processing',
                        'Ready' => 'ready',
                        'Completed' => 'completed',
                    ],
                    'attr' => ['class' => 'w-full p-2 border rounded']
                ]);
        }
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Booking::class,
            'is_customer' => false,
        ]);
    }
}