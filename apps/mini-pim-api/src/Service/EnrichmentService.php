<?php

namespace App\Service;

use App\Entity\EnrichmentJob;
use App\Entity\ProductValue;
use App\Repository\AttributeDefinitionRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final class EnrichmentService
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly AttributeDefinitionRepository $attributes,
        private readonly EntityManagerInterface $em,
        private readonly OutboxDispatcher $outbox,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function bulkEnrich(array $productIds, array $values): EnrichmentJob
    {
        $job = (new EnrichmentJob())
            ->setProductIds(array_values(array_map('intval', $productIds)))
            ->setPayload(['values' => $values])
            ->setStatus('running');

        $this->em->persist($job);
        $this->em->flush();

        $updated = [];
        foreach ($productIds as $productId) {
            $product = $this->products->find((int) $productId);
            if (!$product) {
                continue;
            }

            foreach ($values as $row) {
                $code = $row['attribute'] ?? null;
                if (!$code) {
                    continue;
                }
                $attribute = $this->attributes->findOneBy(['code' => $code]);
                if (!$attribute) {
                    continue;
                }

                $existing = null;
                foreach ($product->getValues() as $value) {
                    if (
                        $value->getAttribute()?->getCode() === $code
                        && $value->getLocale() === ($row['locale'] ?? null)
                        && $value->getScope() === ($row['scope'] ?? null)
                    ) {
                        $existing = $value;
                        break;
                    }
                }

                if ($existing) {
                    $existing->setData((string) ($row['data'] ?? ''));
                } else {
                    $value = (new ProductValue())
                        ->setAttribute($attribute)
                        ->setData((string) ($row['data'] ?? ''))
                        ->setLocale($row['locale'] ?? null)
                        ->setScope($row['scope'] ?? null);
                    $product->addValue($value);
                }
            }

            $product->touch();
            $updated[] = $product->getId();
            $this->outbox->recordProductEvent('product.enriched', $product);
        }

        $job->setStatus('completed')->setResult([
            'updatedProductIds' => $updated,
            'updatedCount' => count($updated),
        ]);
        $this->em->flush();

        $this->logger->info('enrichment.completed', [
            'jobId' => $job->getId(),
            'updatedCount' => count($updated),
        ]);

        return $job;
    }
}
