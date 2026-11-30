<?php

declare(strict_types=1);
namespace App\Tests\Integration;
use App\Entity\Customer;
use App\Repository\CustomerRepository;
use App\Repository\ProductRepository;
use App\Repository\SalesOrderRepository;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
final class DoctrineRepositoriesTest extends KernelTestCase
{
    public function testSeedHasAtLeastTwentyCustomersAndThirtyProducts():void{self::bootKernel();self::assertGreaterThanOrEqual(20,static::getContainer()->get(CustomerRepository::class)->countAll());self::assertGreaterThanOrEqual(30,static::getContainer()->get(ProductRepository::class)->countAll());}
    public function testDqlTopCustomersReturnsAtMostFiveRows():void{self::bootKernel();$rows=static::getContainer()->get(CustomerRepository::class)->findTopByRevenue(5);self::assertLessThanOrEqual(5,count($rows));self::assertNotEmpty($rows);}
    public function testQueryBuilderTopProductsReturnsAtMostFiveRows():void{self::bootKernel();$rows=static::getContainer()->get(ProductRepository::class)->findTopSellingProducts(5);self::assertLessThanOrEqual(5,count($rows));self::assertNotEmpty($rows);}
    public function testOrdersArePaginated():void{self::bootKernel();$page=static::getContainer()->get(SalesOrderRepository::class)->findPaginatedByStatus(null,1,10);self::assertGreaterThanOrEqual(50,$page['totalItems']);self::assertLessThanOrEqual(10,count($page['items']));self::assertCount(count($page['items']),$page['order_totals']);}
    public function testOrdersCanBeFilteredByStatusAndCustomer():void{self::bootKernel();$orders=static::getContainer()->get(SalesOrderRepository::class);self::assertNotEmpty($orders->findByStatus('new'));$customer=static::getContainer()->get(CustomerRepository::class)->findOneBy(['email'=>'employee01@company.test']);self::assertInstanceOf(Customer::class,$customer);self::assertNotEmpty($orders->findByCustomer($customer));}
}
