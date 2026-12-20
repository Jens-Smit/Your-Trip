<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class ActivityCommentType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('text', TextareaType::class, [
                'label' => 'Kommentar',
                'attr' => [
                    'maxlength' => 1000,
                    'rows' => 3,
                    'placeholder' => 'Teile einen Tipp zu dieser Aktivität …',
                ],
                'constraints' => [
                    new NotBlank(),
                    new Length(max: 1000),
                ],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        // The CSRF token is rendered explicitly in the template with a
        // fixed token id so the controller can validate it independently.
        $resolver->setDefault('csrf_protection', false);
    }
}
