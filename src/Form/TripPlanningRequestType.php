<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TripPlanningRequestType extends AbstractType
{
    /**
     * @param array<string, mixed> $options
     */
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        /** @var list<Destination> $destinations */
        $destinations = $options['destinations'];
        $destinationChoices = [];
        foreach ($destinations as $destination) {
            $destinationChoices[$destination->getName()] = $destination->getSlug();
        }

        $builder
            ->add('destinationSlug', ChoiceType::class, [
                'choices' => $destinationChoices,
                'placeholder' => 'Bitte waehlen...',
                'label' => 'Bekanntes Reiseziel',
            ])
            ->add('destinationQuery', TextType::class, [
                'required' => false,
                'label' => 'Oder eigenes Reiseziel suchen (z. B. Luebeck)',
                'attr' => ['placeholder' => 'Stadt oder Ort'],
            ])
            ->add('startDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'label' => 'Startdatum',
            ])
            ->add('endDate', DateType::class, [
                'widget' => 'single_text',
                'required' => false,
                'label' => 'Enddatum',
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
            ->add('budgetTotalMinor', IntegerType::class, [
                'required' => false,
                'label' => 'Budget (EUR, Cent)',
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
            'destinations' => [],
        ]);
        $resolver->setAllowedTypes('destinations', 'array');
    }
}
