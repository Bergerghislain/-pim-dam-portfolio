<?php

namespace App\Controller;

use App\Repository\EnrichmentJobRepository;
use App\Service\EnrichmentService;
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
        private readonly EnrichmentJobRepository $jobs,
        private readonly EnrichmentService $enrichment,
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
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $productIds = $data['productIds'] ?? [];
        $values = $data['values'] ?? [];
        if (!$productIds || !$values) {
            return $this->json(['error' => 'productIds and values are required'], Response::HTTP_BAD_REQUEST);
        }

        $job = $this->enrichment->bulkEnrich($productIds, $values);
        $json = $this->serializer->serialize($job, 'json', ['groups' => ['job:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }
}
