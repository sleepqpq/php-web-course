<?php

declare(strict_types=1);

namespace App\Form;

use App\Model\CustomerDemoInput;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\Email;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;

final class CustomerDemoType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'ФИО сотрудника',
                'constraints' => [
                    new NotBlank(message: 'Укажите имя сотрудника.'),
                    new Length(max: 255, maxMessage: 'Имя не должно превышать 255 символов.'),
                ],
                'attr' => ['autocomplete' => 'name'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Корпоративная почта',
                'constraints' => [
                    new NotBlank(message: 'Укажите электронную почту.'),
                    new Email(message: 'Введите корректный адрес электронной почты.'),
                    new Length(max: 255, maxMessage: 'Email не должен превышать 255 символов.'),
                ],
                'attr' => ['autocomplete' => 'email'],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Проверить данные',
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => CustomerDemoInput::class,
        ]);
    }
}
