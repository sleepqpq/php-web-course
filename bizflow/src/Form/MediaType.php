<?php

declare(strict_types=1);

namespace App\Form;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\FileType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints as Assert;

final class MediaType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('file', FileType::class, [
            'label' => 'Изображение товара',
            'mapped' => false,
            'required' => true,
            'attr' => ['accept' => 'image/jpeg,image/png,image/webp'],
            'constraints' => [
                new Assert\File(
                    maxSize: '5000000',
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                    mimeTypesMessage: 'Разрешены только JPEG, PNG и WebP.',
                ),
                new Assert\Image(
                    maxWidth: 6000,
                    maxHeight: 6000,
                    mimeTypes: ['image/jpeg', 'image/png', 'image/webp'],
                ),
            ],
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'csrf_protection' => true,
            'csrf_token_id' => 'media_upload',
        ]);
    }
}
