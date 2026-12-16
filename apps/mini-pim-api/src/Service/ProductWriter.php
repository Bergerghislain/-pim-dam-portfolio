<?php

namespace App\Service;

use App\Entity\Product;
use App\Entity\ProductValue;
use App\Entity\ProductVariant;
use App\Repository\AttributeDefinitionRepository;
use Doctrine\ORM\EntityManagerInterface;

final class ProductWriter
{
    public function __construct(
        private readonly AttributeDefinitionRepository $attributes,
        private readonly EntityManagerInterface $em,
        private readonly OutboxDispatcher $outbox,
    ) {
    }

    public function create(array $data): Product
    {
        $product = (new Product())
            ->setSku(trim((string) $data['sku']))
            ->setName(trim((string) $data['name']))
            ->setFamily((string) ($data['family'] ?? 'default'))
            ->setStatus((string) ($data['status'] ?? 'draft'));

        $this->replaceValues($product, $data['values'] ?? []);
        $this->replaceVariants($product, $data['variants'] ?? []);

        $this->em->persist($product);
        $this->em->flush();
        $this->outbox->recordProductEvent('product.created', $product);

        return $product;
    }

    public function update(Product $product, array $data): Product
    {
        if (isset($data['name'])) {
            $product->setName(trim((string) $data['name']));
        }
        if (isset($data['family'])) {
            $product->setFamily((string) $data['family']);
        }
        if (isset($data['status'])) {
            $product->setStatus((string) $data['status']);
        }
        if (array_key_exists('values', $data)) {
            foreach ($product->getValues()->toArray() as $value) {
                $product->getValues()->removeElement($value);
                $this->em->remove($value);
            }
            $this->replaceValues($product, $data['values'] ?? []);
        }
        if (array_key_exists('variants', $data)) {
            foreach ($product->getVariants()->toArray() as $variant) {
                $product->getVariants()->removeElement($variant);
                $this->em->remove($variant);
            }
            $this->replaceVariants($product, $data['variants'] ?? []);
        }

        $product->touch();
        $this->em->flush();
        $this->outbox->recordProductEvent('product.updated', $product);

        return $product;
    }

    public function delete(Product $product): void
    {
        $payload = ['id' => $product->getId(), 'sku' => $product->getSku()];
        $this->em->remove($product);
        $this->em->flush();
        $this->outbox->record('product.deleted', $payload);
    }

    private function replaceValues(Product $product, array $values): void
    {
        foreach ($values as $row) {
            $code = $row['attribute'] ?? $row['code'] ?? null;
            if (!$code) {
                continue;
            }
            $attribute = $this->attributes->findOneBy(['code' => $code]);
            if (!$attribute) {
                continue;
            }
            $value = (new ProductValue())
                ->setAttribute($attribute)
                ->setData((string) ($row['data'] ?? ''))
                ->setLocale($row['locale'] ?? null)
                ->setScope($row['scope'] ?? null);
            $product->addValue($value);
        }
    }

    private function replaceVariants(Product $product, array $variants): void
    {
        foreach ($variants as $row) {
            if (empty($row['sku'])) {
                continue;
            }
            $variant = (new ProductVariant())
                ->setSku((string) $row['sku'])
                ->setAxes((array) ($row['axes'] ?? []));
            $product->addVariant($variant);
        }
    }
}
