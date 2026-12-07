<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Product;
use App\Model\AddOrderItemInput;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

final class OrderItemAddType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('product', EntityType::class, [
            'class' => Product::class,
            'choice_label' => static fn (Product $product): string => sprintf('%s (%s)', $product->getName(), $product->getSku()),
            'query_builder' => static fn ($repository) => $repository->createQueryBuilder('product')->andWhere('product.active = true')->orderBy('product.name'),
            'label' => 'Товар / услуга',
            'placeholder' => 'Выберите позицию',
        ])->add('quantity', IntegerType::class, ['label' => 'Количество', 'constraints' => [new Range(min: 1, max: 1000)], 'attr' => ['min' => 1, 'max' => 1000]])
          ->add('submit', SubmitType::class, ['label' => 'Добавить позицию']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => AddOrderItemInput::class, 'csrf_protection' => true]);
    }
}
