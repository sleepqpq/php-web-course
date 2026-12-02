<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Support\AuthenticatedWebTestCase;

final class ProductManagementTest extends AuthenticatedWebTestCase
{
    public function testManagerCanViewProductsAndEditProduct(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_MANAGER');
        $client->request('GET', '/products');
        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Товары и услуги');
        $client->request('GET', '/products/1/edit');
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[name="product[name]"]');
        self::assertSelectorExists('input[name="product[sku]"]');
    }

    public function testSalesUserCannotAccessProductManagement(): void
    {
        $client = $this->createAuthenticatedClient('ROLE_SALES');
        $client->request('GET', '/products');
        self::assertResponseStatusCodeSame(403);
        $client->request('GET', '/customers');
        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('nav a[href="/products"]');
    }
}
