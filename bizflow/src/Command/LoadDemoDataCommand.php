<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Entity\User;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:demo:seed', description: 'Создаёт воспроизводимые демонстрационные данные BizFlow (без удаления существующих записей).')]
final class LoadDemoDataCommand extends Command
{
    private const CUSTOMER_FIRST_NAMES = ['Александр', 'Мария', 'Иван', 'Анна', 'Дмитрий', 'Елена', 'Сергей', 'Ольга', 'Михаил', 'Наталья'];
    private const CUSTOMER_LAST_NAMES = ['Петров', 'Смирнова', 'Иванов', 'Кузнецова', 'Соколов', 'Попова', 'Лебедев', 'Новикова', 'Морозов', 'Волкова'];
    private const DEPARTMENTS = ['ИТ-отдел', 'Бухгалтерия', 'Отдел продаж', 'Логистика', 'Кадры'];
    private const PRODUCT_NAMES = [
        'Диагностика рабочей станции', 'Настройка VPN', 'Настройка корпоративной почты', 'Установка ПО', 'Настройка принтера',
        'Замена клавиатуры', 'Замена SSD', 'Настройка Wi-Fi', 'Восстановление доступа', 'Резервное копирование',
        'Настройка рабочего места', 'Обновление ОС', 'Установка антивируса', 'Настройка маршрутизатора', 'Подключение монитора',
        'Замена оперативной памяти', 'Настройка сканера', 'Проверка сети', 'Восстановление файлов', 'Обслуживание ноутбука',
        'Настройка IP-телефонии', 'Обновление драйверов', 'Настройка доступа к папкам', 'Аудит безопасности', 'Настройка домена',
        'Подготовка нового ПК', 'Перенос профиля пользователя', 'Устранение сетевой ошибки', 'Настройка двухфакторной защиты', 'Техническая консультация',
    ];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly CustomerRepository $customerRepository,
        private readonly ProductRepository $productRepository,
        private readonly SalesOrderRepository $orderRepository,
        private readonly UserRepository $userRepository,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly KernelInterface $kernel,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->kernel->getEnvironment() === 'prod') {
            $io->error('Seed-команда отключена в production-окружении.');
            return Command::FAILURE;
        }

        $password = (string) ($_SERVER['BIZFLOW_DEMO_PASSWORD'] ?? $_ENV['BIZFLOW_DEMO_PASSWORD'] ?? '');
        if (strlen($password) < 10 || $password === 'replace_with_local_demo_password') {
            $io->error('BIZFLOW_DEMO_PASSWORD должен содержать не менее 10 символов.');
            return Command::FAILURE;
        }

        $created = ['users' => 0, 'customers' => 0, 'products' => 0, 'orders' => 0, 'items' => 0];
        $referenceDate = new \DateTimeImmutable('today 09:00:00');
        $this->entityManager->wrapInTransaction(function () use ($password, &$created, $referenceDate): void {
            foreach ([
                ['admin@bizflow.local', 'Администратор BizFlow', ['ROLE_ADMIN']],
                ['manager@bizflow.local', 'Менеджер BizFlow', ['ROLE_MANAGER']],
                ['sales@bizflow.local', 'Специалист отдела продаж', ['ROLE_SALES']],
                ['user@bizflow.local', 'Обычный пользователь', ['ROLE_USER']],
            ] as [$email, $fullName, $roles]) {
                $user = $this->userRepository->findOneBy(['email' => $email]);
                if (!$user instanceof User) {
                    $user = (new User())->setEmail($email)->setFullName($fullName)->setRoles($roles)->setActive(true);
                    $user->setPassword($this->passwordHasher->hashPassword($user, $password));
                    $this->entityManager->persist($user);
                    ++$created['users'];
                }
            }
            $this->entityManager->flush();

            for ($i = 1; $i <= 20; ++$i) {
                $email = sprintf('employee%02d@company.test', $i);
                if ($this->customerRepository->findOneBy(['email' => $email]) instanceof Customer) {
                    continue;
                }
                $first = self::CUSTOMER_FIRST_NAMES[($i - 1) % count(self::CUSTOMER_FIRST_NAMES)];
                $last = self::CUSTOMER_LAST_NAMES[($i - 1) % count(self::CUSTOMER_LAST_NAMES)];
                $department = self::DEPARTMENTS[($i - 1) % count(self::DEPARTMENTS)];
                $customer = (new Customer())
                    ->setName($first . ' ' . $last . ' ' . $i)
                    ->setEmail($email)
                    ->setPhone(sprintf('+7 900 %03d-%02d-%02d', 100 + $i, $i, 10 + $i))
                    ->setCompany($department)
                    ->setComment('Воспроизводимая демонстрационная запись BizFlow.')
                    ->setActive($i % 7 !== 0)
                    ->setVip($i % 10 === 0)
                    ->setCreatedAt($referenceDate->modify(sprintf('-%d days', (($i - 1) % 28))));
                $this->entityManager->persist($customer);
                ++$created['customers'];
            }
            $this->entityManager->flush();

            foreach (self::PRODUCT_NAMES as $index => $name) {
                $number = $index + 1;
                $sku = sprintf('WORK-%03d', $number);
                if ($this->productRepository->findOneBy(['sku' => $sku]) instanceof Product) {
                    continue;
                }
                $cost = 700 + ($number * 137);
                $product = (new Product())
                    ->setName($name)
                    ->setSku($sku)
                    ->setCostCents($cost)
                    ->setPriceCents($cost + 450 + ($number * 25))
                    ->setActive($number % 13 !== 0)
                    ->setCreatedAt($referenceDate->modify('-30 days'));
                $this->entityManager->persist($product);
                ++$created['products'];
            }
            $this->entityManager->flush();

            $customers = [];
            for ($i = 1; $i <= 20; ++$i) {
                $customer = $this->customerRepository->findOneBy(['email' => sprintf('employee%02d@company.test', $i)]);
                if ($customer instanceof Customer) {
                    $customers[] = $customer;
                }
            }
            $products = [];
            for ($i = 1; $i <= 30; ++$i) {
                $product = $this->productRepository->findOneBy(['sku' => sprintf('WORK-%03d', $i)]);
                if ($product instanceof Product) {
                    $products[] = $product;
                }
            }
            $salesUser = $this->userRepository->findOneBy(['email' => 'sales@bizflow.local']);
            if (!$salesUser instanceof User || count($customers) < 20 || count($products) < 30) {
                throw new \RuntimeException('Не удалось получить подготовленный набор клиентов, товаров или пользователя продаж.');
            }

            $statuses = ['new', 'confirmed', 'paid', 'shipped', 'completed', 'cancelled'];
                for ($i = 1; $i <= 50; ++$i) {
                $orderNumber = sprintf('SEED-2026-%04d', $i);
                if ($this->orderRepository->findOneBy(['orderNumber' => $orderNumber]) instanceof SalesOrder) {
                    continue;
                }
                $createdAt = $referenceDate->modify(sprintf('-%d days', $i - 1))->setTime(8 + ($i % 9), 0);
                $order = new SalesOrder($customers[(($i * 7) - 1) % count($customers)], $orderNumber, $statuses[($i - 1) % count($statuses)], $salesUser);
                $order->setCreatedAt($createdAt)->setUpdatedAt($createdAt);
                for ($line = 0; $line < 2; ++$line) {
                    $product = $products[(($i * 3 + $line * 11) - 1) % count($products)];
                    $quantity = 1 + (($i + $line) % 5);
                    $item = new OrderItem($product, $quantity, $product->getPriceCents(), $product->getCostCents());
                    $order->addItem($item);
                    $this->entityManager->persist($item);
                    ++$created['items'];
                }
                $this->entityManager->persist($order);
                ++$created['orders'];
            }
            $this->entityManager->flush();
        });

        $io->success('Демонстрационные данные готовы. Повторный запуск не дублирует записи.');
        $io->table(['Тип', 'Добавлено этим запуском'], [
            ['Пользователи', $created['users']],
            ['Клиенты', $created['customers']],
            ['Товары', $created['products']],
            ['Заказы', $created['orders']],
            ['Позиции заказов', $created['items']],
        ]);
        $io->note('Тестовые учётные записи: admin@bizflow.local, manager@bizflow.local, sales@bizflow.local, user@bizflow.local. Пароль задаётся через BIZFLOW_DEMO_PASSWORD.');
        return Command::SUCCESS;
    }
}
