<?php

namespace App\Tests\Api;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ProductApiTest extends WebTestCase
{
    public function testHealthEndpoint(): void
    {
        $client = static::createClient();
        $client->request('GET', '/api/health');

        self::assertResponseIsSuccessful();
        $payload = json_decode($client->getResponse()->getContent() ?: '{}', true);
        self::assertSame('ok', $payload['status'] ?? null);
        self::assertSame('mini-pim-api', $payload['service'] ?? null);
    }

    public function testProductLifecycleAndEnrichment(): void
    {
        $client = static::createClient();
        $suffix = bin2hex(random_bytes(4));
        $sku = 'TST-'.$suffix;
        $attrCode = 'description_'.$suffix;

        $client->request('POST', '/api/attributes', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'code' => $attrCode,
            'label' => 'Description',
            'type' => 'text',
            'localizable' => true,
            'scopable' => true,
        ], JSON_THROW_ON_ERROR));
        self::assertResponseStatusCodeSame(201);

        $client->request('POST', '/api/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'sku' => $sku,
            'name' => 'Test Product',
            'family' => 'demo',
            'status' => 'draft',
            'values' => [
                ['attribute' => $attrCode, 'data' => 'Initial copy', 'locale' => 'en_US', 'scope' => 'ecommerce'],
            ],
            'variants' => [
                ['sku' => $sku.'-S', 'axes' => ['size' => 'S']],
            ],
        ], JSON_THROW_ON_ERROR));

        self::assertResponseStatusCodeSame(201);
        $created = json_decode($client->getResponse()->getContent() ?: '{}', true);
        self::assertSame($sku, $created['sku'] ?? null);
        $id = $created['id'] ?? null;
        self::assertNotNull($id);

        $client->request('POST', '/api/enrichment/bulk', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productIds' => [$id],
            'values' => [
                ['attribute' => $attrCode, 'data' => 'Enriched copy', 'locale' => 'en_US', 'scope' => 'ecommerce'],
            ],
        ], JSON_THROW_ON_ERROR));
        self::assertResponseIsSuccessful();
        $job = json_decode($client->getResponse()->getContent() ?: '{}', true);
        self::assertSame('completed', $job['status'] ?? null);

        $client->request('GET', '/api/products/'.$id);
        self::assertResponseIsSuccessful();
        $product = json_decode($client->getResponse()->getContent() ?: '{}', true);
        $descriptions = array_values(array_filter(
            $product['values'] ?? [],
            static fn (array $v): bool => ($v['attribute']['code'] ?? null) === $attrCode
        ));
        self::assertNotEmpty($descriptions);
        self::assertSame('Enriched copy', $descriptions[0]['data'] ?? null);

        $client->request('GET', '/api/events');
        self::assertResponseIsSuccessful();
        $events = json_decode($client->getResponse()->getContent() ?: '[]', true);
        $types = array_column($events, 'type');
        self::assertContains('product.created', $types);
        self::assertContains('product.enriched', $types);
    }
}
