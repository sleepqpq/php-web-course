<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Response;
use App\Repository\CustomerRepositoryInterface;
use InvalidArgumentException;

final readonly class CustomerController
{
    public function __construct(private CustomerRepositoryInterface $customers)
    {
    }

    public function index(): Response
    {
        return Response::json(['data' => $this->customers->findAll()]);
    }

    public function show(int $id): Response
    {
        $customer = $this->customers->find($id);
        if ($customer === null) {
            return Response::json(['error' => 'Сотрудник не найден.'], 404);
        }
        return Response::json(['data' => $customer]);
    }

    /** @param array<string, mixed> $data */
    public function create(array $data): Response
    {
        $name = $data['name'] ?? null;
        $email = $data['email'] ?? null;

        if (!is_string($name) || trim($name) === '' || strlen($name) > 255) {
            throw new InvalidArgumentException('Поле name обязательно и должно содержать не более 255 байт.');
        }
        if (!is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false || strlen($email) > 255) {
            throw new InvalidArgumentException('Укажите корректный email длиной не более 255 байт.');
        }

        $id = $this->customers->create(trim($name), trim($email));
        return Response::json([
            'message' => 'Сотрудник успешно добавлен.',
            'data' => ['id' => $id, 'name' => trim($name), 'email' => trim($email)],
        ], 201);
    }

    public function orders(int $id): Response
    {
        if ($this->customers->find($id) === null) {
            return Response::json(['error' => 'Сотрудник не найден.'], 404);
        }
        return Response::json(['data' => $this->customers->findOrdersByCustomer($id)]);
    }

    public function stats(int $id): Response
    {
        if ($this->customers->find($id) === null) {
            return Response::json(['error' => 'Сотрудник не найден.'], 404);
        }
        return Response::json(['data' => $this->customers->getCustomerOrderStats($id)]);
    }

    public function searchByEmail(string $email): Response
    {
        if (trim($email) === '') {
            throw new \InvalidArgumentException('Параметр email обязателен.');
        }
        $customer = $this->customers->findByEmail($email);
        if ($customer === null) {
            return Response::json(['data' => null, 'message' => 'Сотрудник не найден.'], 404);
        }
        return Response::json(['data' => $customer]);
    }

    public function withoutOrders(): Response
    {
        return Response::json(['data' => $this->customers->findCustomersWithoutOrders()]);
    }

    public function topCustomers(): Response
    {
        return Response::json(['data' => $this->customers->getTopCustomersByRevenue(5)]);
    }
}
