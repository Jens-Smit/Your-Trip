<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\TripPlanningRequest;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\NumberType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TripPlanningRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $today = (new \DateTimeImmutable('today'))->format('Y-m-d');

        $builder
            ->add('destinationQuery', TextType::class, [
                'label' => 'Reiseziel',
                'attr' => [
                    'placeholder' => 'z. B. Luebeck, Lissabon, ...',
                    'autocomplete' => 'off',
                ],
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'label' => 'Von',
                'attr' => ['min' => $today],
            ])
            ->add('endDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'label' => 'Bis',
                'attr' => ['min' => $today],
            ])
            ->add('adults', IntegerType::class, ['label' => 'Erwachsene'])
            ->add('children', IntegerType::class, ['label' => 'Kinder'])
            ->add('interests', ChoiceType::class, [
                'choices' => [
                    'Strand' => 'beach',
                    'Natur' => 'nature',
                    'Kultur' => 'culture',
                    'Kulinarik' => 'food',
                    'Abenteuer' => 'adventure',
                    'Wellness' => 'wellness',
                    'Familie' => 'family',
                    'Geschichte' => 'history',
                    'Nachtleben' => 'nightlife',
                    'Shopping' => 'shopping',
                ],
                'multiple' => true,
                'expanded' => true,
                'required' => false,
                'label' => 'Interessen',
            ])
            ->add('notes', TextareaType::class, [
                'required' => false,
                'label' => 'Individuelle Wuensche',
            ])
            ->add('budgetEur', NumberType::class, [
                'required' => false,
                'label' => 'Budget (Euro)',
                'scale' => 2,
                'html5' => true,
                'attr' => [
                    'step' => '0.01',
                    'min' => '0',
                    'inputmode' => 'decimal',
                    'placeholder' => 'z. B. 1200',
                ],
            ])
            ->add('mobility', ChoiceType::class, [
                'choices' => [
                    'Zu Fuss' => TripPlanningRequest::MOBILITY_WALK,
                    'Oeffentliche Verkehrsmittel' => TripPlanningRequest::MOBILITY_PUBLIC,
                    'Mietwagen' => TripPlanningRequest::MOBILITY_CAR,
                    'Fahrrad' => TripPlanningRequest::MOBILITY_BIKE,
                ],
                'label' => 'Fortbewegung',
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Reise planen',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => TripPlanningRequest::class,
        ]);
    }
}
