<?php

declare(strict_types=1);

namespace App\Form;

use App\Entity\Customer;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\EmailType;
use Symfony\Component\Form\Extension\Core\Type\SubmitType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/** Полноценная форма создания и редактирования сотрудника BizFlow. */
final class CustomerType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('name', TextType::class, [
                'label' => 'ФИО сотрудника',
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'autocomplete' => 'name',
                    'maxlength' => 255,
                    'placeholder' => 'Например, Иван Петров',
                    'class' => 'form-control',
                ],
                'row_attr' => ['class' => 'field'],
            ])
            ->add('email', EmailType::class, [
                'label' => 'Электронная почта',
                'required' => true,
                'empty_data' => '',
                'attr' => [
                    'autocomplete' => 'email',
                    'maxlength' => 255,
                    'placeholder' => 'name@company.test',
                    'class' => 'form-control',
                ],
                'row_attr' => ['class' => 'field'],
            ])
            ->add('phone', TextType::class, [
                'label' => 'Телефон',
                'required' => false,
                'attr' => [
                    'autocomplete' => 'tel',
                    'maxlength' => 32,
                    'placeholder' => '+7 900 000-00-00',
                    'class' => 'form-control',
                ],
                'row_attr' => ['class' => 'field'],
            ])
            ->add('company', TextType::class, [
                'label' => 'Компания / отдел',
                'required' => false,
                'attr' => [
                    'maxlength' => 255,
                    'placeholder' => 'Например, ИТ-отдел',
                    'class' => 'form-control',
                ],
                'row_attr' => ['class' => 'field'],
            ])
            ->add('comment', TextareaType::class, [
                'label' => 'Комментарий',
                'required' => false,
                'attr' => [
                    'maxlength' => 1000,
                    'rows' => 4,
                    'placeholder' => 'Дополнительная информация (не более 1000 символов)',
                    'class' => 'form-control',
                ],
                'row_attr' => ['class' => 'field field--wide'],
            ])
            ->add('submit', SubmitType::class, [
                'label' => 'Сохранить сотрудника',
                'attr' => ['class' => 'button'],
                'row_attr' => ['class' => 'actions'],
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Customer::class,
            'csrf_protection' => true,
            'csrf_token_id' => 'customer_form',
        ]);
    }
}
