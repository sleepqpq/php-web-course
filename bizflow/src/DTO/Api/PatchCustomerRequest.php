<?php

declare(strict_types=1);

namespace App\DTO\Api;

use OpenApi\Attributes as OA;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Component\Validator\Constraints as Assert;

#[OA\Schema(
    schema: 'PatchCustomerRequest',
    properties: [
        new OA\Property(property: 'name', type: 'string', nullable: true, maxLength: 255),
        new OA\Property(property: 'email', type: 'string', format: 'email', nullable: true, maxLength: 255),
        new OA\Property(property: 'phone', type: 'string', nullable: true, maxLength: 32),
        new OA\Property(property: 'company', type: 'string', nullable: true, maxLength: 255),
    ],
    type: 'object'
)]
#[Assert\Callback(callback: 'validate')]
final class PatchCustomerRequest
{
    /** @var list<string> */
    public array $providedFields = [];

    public mixed $name = null;
    public mixed $email = null;
    public mixed $phone = null;
    public mixed $company = null;

    private static function unicodeLength(string $value): int
    {
        $count = preg_match_all('/./us', $value);
        return $count === false ? PHP_INT_MAX : $count;
    }

    public function validate(ExecutionContextInterface $context): void
    {
        if ($this->providedFields === []) {
            $context->buildViolation('Передайте хотя бы одно поле для изменения.')
                ->atPath('providedFields')->addViolation();
            return;
        }

        if (in_array('name', $this->providedFields, true)) {
            if (!is_string($this->name) || trim($this->name) === '') {
                $context->buildViolation('Имя должно быть непустой строкой.')
                    ->atPath('name')->addViolation();
            } elseif (self::unicodeLength($this->name) > 255) {
                $context->buildViolation('Имя не должно превышать 255 символов.')
                    ->atPath('name')->addViolation();
            }
        }

        if (in_array('email', $this->providedFields, true)) {
            if (!is_string($this->email) || filter_var($this->email, FILTER_VALIDATE_EMAIL) === false) {
                $context->buildViolation('Введите корректный email.')
                    ->atPath('email')->addViolation();
            } elseif (self::unicodeLength($this->email) > 255) {
                $context->buildViolation('Email не должен превышать 255 символов.')
                    ->atPath('email')->addViolation();
            }
        }

        foreach (['phone' => 32, 'company' => 255] as $field => $maxLength) {
            if (!in_array($field, $this->providedFields, true)) {
                continue;
            }
            $value = $this->{$field};
            if ($value !== null && (!is_string($value) || self::unicodeLength($value) > $maxLength)) {
                $context->buildViolation(sprintf('Поле %s должно быть строкой длиной не более %d символов или null.', $field, $maxLength))
                    ->atPath($field)->addViolation();
            }
        }
    }
}
