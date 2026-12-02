<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Product;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\CheckboxType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class ProductType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, ['label' => 'Название'])
            ->add('sku', TextType::class, ['label' => 'Артикул'])
            ->add('costCents', IntegerType::class, ['label' => 'Себестоимость, копейки'])
            ->add('priceCents', IntegerType::class, ['label' => 'Цена, копейки'])
            ->add('active', CheckboxType::class, ['label' => 'Активен', 'required' => false])
            ->add('submit', SubmitType::class, ['label' => 'Сохранить товар']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => Product::class, 'csrf_protection' => true]);
    }
}
