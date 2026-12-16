<?php

namespace App\Controller;

use App\Repository\ProductRepository;
use App\Service\ProductWriter;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/products')]
class ProductController extends AbstractController
{
    public function __construct(
        private readonly ProductRepository $products,
        private readonly ProductWriter $writer,
        private readonly SerializerInterface $serializer,
    ) {
    }

    #[Route('', name: 'products_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->products->findBy([], ['updatedAt' => 'DESC']);

        return $this->serialized($items, ['product:list']);
    }

    #[Route('/{id}', name: 'products_get', methods: ['GET'], requirements: ['id' => '\d+'])]
    public function get(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        return $this->serialized($product, ['product:read']);
    }

    #[Route('', name: 'products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }
        if (empty($data['sku']) || empty($data['name'])) {
            return $this->json(['error' => 'sku and name are required'], Response::HTTP_BAD_REQUEST);
        }

        if ($this->products->findOneBy(['sku' => $data['sku']])) {
            return $this->json(['error' => 'SKU already exists'], Response::HTTP_CONFLICT);
        }

        $product = $this->writer->create($data);

        return $this->serialized($product, ['product:read'], Response::HTTP_CREATED);
    }

    #[Route('/{id}', name: 'products_update', methods: ['PUT', 'PATCH'], requirements: ['id' => '\d+'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true);
        if (!is_array($data)) {
            return $this->json(['error' => 'Invalid JSON body'], Response::HTTP_BAD_REQUEST);
        }

        $product = $this->writer->update($product, $data);

        return $this->serialized($product, ['product:read']);
    }

    #[Route('/{id}', name: 'products_delete', methods: ['DELETE'], requirements: ['id' => '\d+'])]
    public function delete(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $this->writer->delete($product);

        return $this->json(['deleted' => true]);
    }

    private function serialized(mixed $data, array $groups, int $status = Response::HTTP_OK): JsonResponse
    {
        $json = $this->serializer->serialize($data, 'json', ['groups' => $groups]);

        return new JsonResponse($json, $status, [], true);
    }
}
