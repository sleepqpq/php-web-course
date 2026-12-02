<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Customer;
use App\Entity\Product;
use App\Model\CreateOrderInput;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Range;

final class OrderCreateType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('customer', EntityType::class, [
                'class' => Customer::class,
                'choice_label' => static fn (Customer $customer): string => $customer->getName() . ' — ' . $customer->getEmail(),
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('customer')->andWhere('customer.active = true')->orderBy('customer.name', 'ASC'),
                'label' => 'Заявитель',
                'placeholder' => 'Выберите сотрудника',
            ])
            ->add('product', EntityType::class, [
                'class' => Product::class,
                'choice_label' => static fn (Product $product): string => sprintf('%s (%s)', $product->getName(), $product->getSku()),
                'query_builder' => static fn ($repository) => $repository->createQueryBuilder('product')->andWhere('product.active = true')->orderBy('product.name', 'ASC'),
                'label' => 'Товар / работа',
                'placeholder' => 'Выберите позицию',
            ])
            ->add('quantity', IntegerType::class, [
                'label' => 'Количество',
                'constraints' => [new Range(min: 1, max: 100)],
                'attr' => ['min' => 1, 'max' => 100],
            ])
            ->add('submit', SubmitType::class, ['label' => 'Сохранить заявку']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => CreateOrderInput::class, 'csrf_protection' => true]);
    }

    public function getBlockPrefix(): string
    {
        return 'create_order';
    }
}
