<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\DiscountSimulatorInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

final class DiscountSimulatorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('plannedVolume', IntegerType::class, ['label' => 'Планируемый объём, шт.', 'attr' => ['min' => 1, 'max' => 1000000]])
            ->add('unitPrice', TextType::class, ['label' => 'Текущая цена, ₽'])
            ->add('unitCost', TextType::class, ['label' => 'Себестоимость, ₽'])
            ->add('discountPercent', TextType::class, ['label' => 'Планируемая скидка, %'])
            ->add('submit', SubmitType::class, ['label' => 'Рассчитать']);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults(['data_class' => DiscountSimulatorInput::class, 'csrf_protection' => true]);
    }
}
