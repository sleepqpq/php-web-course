<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\CustomerInput;
use Symfony\Component\HttpFoundation\Session\SessionInterface;

/**
 * Временное хранилище демонстрационных сотрудников в пользовательской сессии.
 * Это учебный адаптер для ЛР-04, а не замена MySQL-репозиториям из plain-php/.
 */
final class CustomerSessionRepository
{
    private const SESSION_KEY = 'bizflow.lab04.customers';

    public function __construct(private readonly DemoDataProvider $dataProvider)
    {
    }

    /** @return list<array<string, int|string>> */
    public function all(SessionInterface $session): array
    {
        return array_values($this->load($session));
    }

    /** @return array<string, int|string>|null */
    public function find(SessionInterface $session, int $id): ?array
    {
        $customers = $this->load($session);

        return $customers[$id] ?? null;
    }

    /** @return array<string, int|string> */
    public function create(SessionInterface $session, CustomerInput $input): array
    {
        $customers = $this->load($session);
        $nextId = $customers === [] ? 1 : max(array_keys($customers)) + 1;
        $customer = $this->mapInput($nextId, $input);
        $customers[$nextId] = $customer;
        $session->set(self::SESSION_KEY, $customers);

        return $customer;
    }

    /** @return array<string, int|string>|null */
    public function update(SessionInterface $session, int $id, CustomerInput $input): ?array
    {
        $customers = $this->load($session);

        if (!isset($customers[$id])) {
            return null;
        }

        $customer = $this->mapInput($id, $input);
        $customers[$id] = $customer;
        $session->set(self::SESSION_KEY, $customers);

        return $customer;
    }

    /** @return array<int, array<string, int|string>> */
    private function load(SessionInterface $session): array
    {
        $customers = $session->get(self::SESSION_KEY);

        if (is_array($customers)) {
            return $customers;
        }

        $customers = [];

        foreach ($this->dataProvider->getCustomers() as $customer) {
            $id = (int) $customer['id'];
            $customers[$id] = [
                'id' => $id,
                'name' => (string) $customer['name'],
                'email' => (string) $customer['email'],
                'phone' => (string) ($customer['phone'] ?? ''),
                'company' => (string) ($customer['company'] ?? $customer['department'] ?? ''),
                'department' => (string) ($customer['department'] ?? $customer['company'] ?? ''),
                'comment' => (string) ($customer['comment'] ?? ''),
            ];
        }

        $session->set(self::SESSION_KEY, $customers);

        return $customers;
    }

    /** @return array<string, int|string> */
    private function mapInput(int $id, CustomerInput $input): array
    {
        $company = trim((string) $input->company);

        return [
            'id' => $id,
            'name' => trim((string) $input->name),
            'email' => trim((string) $input->email),
            'phone' => trim((string) $input->phone),
            'company' => $company,
            // Сохраняем поле department, которое использовалось в страницах ЛР-03.
            'department' => $company,
            'comment' => trim((string) $input->comment),
        ];
    }
}
