<?php

declare(strict_types=1);
namespace App\Tests\Controller;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
final class BasicRoutesTest extends WebTestCase
{
    public function testHomeAndDashboardAreSuccessful():void{$c=static::createClient();$c->request('GET','/');self::assertResponseIsSuccessful();$c->request('GET','/dashboard');self::assertResponseIsSuccessful();self::assertSelectorTextContains('h1','Панель управления');}
    public function testCustomersAndOrdersUseDoctrineRecords():void{$c=static::createClient();$c->request('GET','/customers');self::assertResponseIsSuccessful();self::assertSelectorExists('table');$c->request('GET','/orders');self::assertResponseIsSuccessful();self::assertSelectorExists('table');}
    public function testProductListAndCustomerOrderHistoryAreAvailable():void{$c=static::createClient();$c->request('GET','/products');self::assertResponseIsSuccessful();$c->request('GET','/customers/1');self::assertResponseIsSuccessful();self::assertSelectorTextContains('body','История заявок');}
    public function testHealthAndRequestInfoStillWork():void{$c=static::createClient();$c->request('GET','/health');self::assertResponseIsSuccessful();$c->request('GET','/request-info');self::assertResponseIsSuccessful();}
    public function testUnknownRouteReturns404():void{$c=static::createClient();$c->request('GET','/missing-path');self::assertResponseStatusCodeSame(404);}
}
