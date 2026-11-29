<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Destination;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * AP-10: editorial form for destination management in the admin area.
 */
final class DestinationAdminType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $isCreate = $options['create'];

        if ($isCreate) {
            $builder
                ->add('slug', TextType::class, [
                    'label' => 'Slug (URL-Teil, z. B. luebeck)',
                    'required' => true,
                    'mapped' => false,
                ]);
        }

        $builder
            ->add('name', TextType::class, ['label' => 'Name'])
            ->add('country', TextType::class, ['label' => 'Land'])
            ->add('tagline', TextType::class, ['label' => 'Schlagzeile'])
            ->add('description', TextareaType::class, ['label' => 'Beschreibung'])
            ->add('bestSeason', TextType::class, ['label' => 'Beste Reisezeit'])
            ->add('recommendedStayDays', IntegerType::class, ['label' => 'Empfohlene Aufenthaltstage'])
            ->add('published', CheckboxType::class, ['label' => 'Ver&ouml;ffentlicht', 'required' => false]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Destination::class,
            'create' => false,
            'csrf_protection' => true,
            'csrf_field_name' => '_token',
            'csrf_token_id' => 'admin_destination_edit',
        ]);

        $resolver->setAllowedTypes('create', 'bool');
    }
}
