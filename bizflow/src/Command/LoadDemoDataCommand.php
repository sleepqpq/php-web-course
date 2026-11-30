<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\Customer;
use App\Entity\OrderItem;
use App\Entity\Product;
use App\Entity\SalesOrder;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\HttpKernel\KernelInterface;

#[AsCommand(name: 'app:demo:seed', description: 'Создаёт воспроизводимые демонстрационные данные Doctrine BizFlow.')]
final class LoadDemoDataCommand extends Command
{
    private const FIRST_NAMES = ['Александр','Мария','Иван','Анна','Дмитрий','Елена','Сергей','Ольга','Михаил','Наталья'];
    private const LAST_NAMES = ['Петров','Смирнова','Иванов','Кузнецова','Соколов','Попова','Лебедев','Новикова','Морозов','Волкова'];
    private const DEPARTMENTS = ['ИТ-отдел','Бухгалтерия','Отдел продаж','Логистика','Кадры'];
    private const PRODUCTS = ['Диагностика рабочей станции','Настройка VPN','Настройка корпоративной почты','Установка ПО','Настройка принтера','Замена клавиатуры','Замена SSD','Настройка Wi-Fi','Восстановление доступа','Резервное копирование','Настройка рабочего места','Обновление ОС','Установка антивируса','Настройка маршрутизатора','Подключение монитора','Замена оперативной памяти','Настройка сканера','Проверка сети','Восстановление файлов','Обслуживание ноутбука','Настройка IP-телефонии','Обновление драйверов','Настройка доступа к папкам','Аудит безопасности','Настройка домена','Подготовка нового ПК','Перенос профиля пользователя','Устранение сетевой ошибки','Настройка двухфакторной защиты','Техническая консультация'];

    public function __construct(private readonly EntityManagerInterface $em, private readonly CustomerRepository $customers, private readonly ProductRepository $products, private readonly SalesOrderRepository $orders, private readonly KernelInterface $kernel) { parent::__construct(); }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        if ($this->kernel->getEnvironment() === 'prod') { $io->error('Seed-команда отключена в production.'); return Command::FAILURE; }
        $counts = ['customers'=>0,'products'=>0,'orders'=>0,'items'=>0];
        $referenceDate = new \DateTimeImmutable('today 09:00:00');
        $this->em->wrapInTransaction(function () use (&$counts, $referenceDate): void {
            for ($i=1; $i<=20; $i++) {
                $email = sprintf('employee%02d@company.test',$i);
                if ($this->customers->findOneBy(['email'=>$email]) instanceof Customer) { continue; }
                $customer = (new Customer())->setName(self::FIRST_NAMES[($i-1)%10].' '.self::LAST_NAMES[($i-1)%10].' '.$i)->setEmail($email)->setPhone(sprintf('+7 900 %03d-%02d-%02d',100+$i,$i,10+$i))->setCompany(self::DEPARTMENTS[($i-1)%5])->setComment('Воспроизводимая демонстрационная запись BizFlow.')->setActive($i%7!==0)->setVip($i%10===0)->setCreatedAt($referenceDate->modify(sprintf('-%d days', (($i-1)%28))));
                $this->em->persist($customer); $counts['customers']++;
            }
            $this->em->flush();
            foreach (self::PRODUCTS as $index=>$name) {
                $number=$index+1; $sku=sprintf('WORK-%03d',$number);
                if ($this->products->findOneBy(['sku'=>$sku]) instanceof Product) { continue; }
                $cost=700+($number*137);
                $product=(new Product())->setName($name)->setSku($sku)->setCostCents($cost)->setPriceCents($cost+450+($number*25))->setActive($number%13!==0)->setCreatedAt($referenceDate->modify('-30 days'));
                $this->em->persist($product); $counts['products']++;
            }
            $this->em->flush();
            $customers=[]; for($i=1;$i<=20;$i++){ $c=$this->customers->findOneBy(['email'=>sprintf('employee%02d@company.test',$i)]); if($c instanceof Customer){$customers[]=$c;} }
            $products=[]; for($i=1;$i<=30;$i++){ $p=$this->products->findOneBy(['sku'=>sprintf('WORK-%03d',$i)]); if($p instanceof Product){$products[]=$p;} }
            if(count($customers)<20||count($products)<30){throw new \RuntimeException('Недостаточно клиентов или товаров для seed.');}
            $statuses=['new','confirmed','paid','shipped','completed','cancelled'];
            for($i=1;$i<=50;$i++){
                $number=sprintf('SEED-2026-%04d',$i); if($this->orders->findOneBy(['orderNumber'=>$number]) instanceof SalesOrder){continue;}
                $createdAt=$referenceDate->modify(sprintf('-%d days', $i-1))->setTime(8+($i%9),0);
                $order=(new SalesOrder($customers[(($i*7)-1)%20],$number,$statuses[($i-1)%6]))->setCreatedAt($createdAt)->setUpdatedAt($createdAt);
                for($line=0;$line<2;$line++){
                    $product=$products[(($i*3+$line*11)-1)%30]; $quantity=1+(($i+$line)%5);
                    $item=new OrderItem($product,$quantity,$product->getPriceCents()); $order->addItem($item); $this->em->persist($item); $counts['items']++;
                }
                $this->em->persist($order); $counts['orders']++;
            }
            $this->em->flush();
        });
        $io->success('Демонстрационные данные готовы; повторный запуск не дублирует записи.');
        $io->table(['Тип','Добавлено этим запуском'],[['Клиенты',$counts['customers']],['Товары',$counts['products']],['Заказы',$counts['orders']],['Позиции заказов',$counts['items']]]);
        return Command::SUCCESS;
    }
}
