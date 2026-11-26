<?php

declare(strict_types=1);

namespace App\Form;

use App\Dto\TripPlanningRequest;
use App\Entity\Destination;
use Doctrine\ORM\EntityRepository;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class TripPlanningRequestType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('destinationSlug', EntityType::class, [
                'class' => Destination::class,
                'choice_label' => 'name',
                'choice_value' => 'slug',
                'query_builder' => static fn (EntityRepository $repository) => $repository->createQueryBuilder('d')->orderBy('d.name', 'ASC'),
                'placeholder' => 'Bitte waehlen...',
                'label' => 'Reiseziel',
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
            ->add('submit', \Symfony\Component\Form\Extension\Core\Type\SubmitType::class, [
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
