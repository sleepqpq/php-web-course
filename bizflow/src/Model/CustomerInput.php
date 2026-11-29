<?php

declare(strict_types=1);

namespace App\Model;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Форма передачи данных сотрудника.
 * Объект используется как DTO: он не является Doctrine Entity и не сохраняется в БД.
 */
final class CustomerInput
{
    #[Assert\NotBlank(message: 'Укажите имя сотрудника.')]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Имя не должно превышать {{ limit }} символов.',
    )]
    public ?string $name = null;

    #[Assert\NotBlank(message: 'Укажите электронную почту.')]
    #[Assert\Email(message: 'Введите корректный адрес электронной почты.')]
    #[Assert\Length(
        max: 255,
        maxMessage: 'Email не должен превышать {{ limit }} символов.',
    )]
    public ?string $email = null;

    #[Assert\Length(
        max: 32,
        maxMessage: 'Телефон не должен превышать {{ limit }} символа.',
    )]
    public ?string $phone = null;

    #[Assert\Length(
        max: 255,
        maxMessage: 'Название компании не должно превышать {{ limit }} символов.',
    )]
    public ?string $company = null;

    #[Assert\Length(
        max: 1000,
        maxMessage: 'Комментарий не должен превышать {{ limit }} символов.',
    )]
    public ?string $comment = null;

    /** Заполняет DTO значениями уже существующей записи для формы редактирования. */
    public static function fromCustomer(array $customer): self
    {
        $input = new self();
        $input->name = (string) ($customer['name'] ?? '');
        $input->email = (string) ($customer['email'] ?? '');
        $input->phone = (string) ($customer['phone'] ?? '');
        $input->company = (string) ($customer['company'] ?? '');
        $input->comment = (string) ($customer['comment'] ?? '');

        return $input;
    }
}
