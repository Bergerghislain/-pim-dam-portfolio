<?php

namespace App\Controller;

use App\Entity\EnrichmentJob;
use App\Entity\OutboxEvent;
use App\Entity\ProductValue;
use App\Repository\AttributeDefinitionRepository;
use App\Repository\EnrichmentJobRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/enrichment')]
class EnrichmentController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly AttributeDefinitionRepository $attributes,
        private readonly EnrichmentJobRepository $jobs,
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
    ) {
    }

    #[Route('/jobs', name: 'enrichment_jobs_list', methods: ['GET'])]
    public function listJobs(): JsonResponse
    {
        $items = $this->jobs->findBy([], ['createdAt' => 'DESC'], 50);
        $json = $this->serializer->serialize($items, 'json', ['groups' => ['job:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('/bulk', name: 'enrichment_bulk', methods: ['POST'])]
    public function bulk(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        $productIds = $data['productIds'] ?? [];
        $values = $data['values'] ?? [];
        if (!$productIds || !$values) {
            return $this->json(['error' => 'productIds and values are required'], Response::HTTP_BAD_REQUEST);
        }

        $job = (new EnrichmentJob())
            ->setProductIds(array_map('intval', $productIds))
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
                    if ($value->getAttribute()?->getCode() === $code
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

            $event = (new OutboxEvent())
                ->setType('product.enriched')
                ->setPayload(['id' => $product->getId(), 'sku' => $product->getSku()]);
            $this->em->persist($event);
        }

        $job->setStatus('completed')->setResult(['updatedProductIds' => $updated]);
        $this->em->flush();

        $json = $this->serializer->serialize($job, 'json', ['groups' => ['job:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }
}
