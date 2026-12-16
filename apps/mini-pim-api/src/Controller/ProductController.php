<?php

namespace App\Controller;

use App\Entity\OutboxEvent;
use App\Entity\Product;
use App\Entity\ProductValue;
use App\Entity\ProductVariant;
use App\Repository\AttributeDefinitionRepository;
use App\Repository\ProductRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        private readonly AttributeDefinitionRepository $attributes,
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
    ) {
    }

    #[Route('', name: 'products_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->products->findBy([], ['updatedAt' => 'DESC']);
        $json = $this->serializer->serialize($items, 'json', ['groups' => ['product:list']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'products_get', methods: ['GET'])]
    public function get(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }
        $json = $this->serializer->serialize($product, 'json', ['groups' => ['product:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('', name: 'products_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true) ?? [];
        if (empty($data['sku']) || empty($data['name'])) {
            return $this->json(['error' => 'sku and name are required'], Response::HTTP_BAD_REQUEST);
        }

        $product = (new Product())
            ->setSku((string) $data['sku'])
            ->setName((string) $data['name'])
            ->setFamily((string) ($data['family'] ?? 'default'))
            ->setStatus((string) ($data['status'] ?? 'draft'));

        $this->applyValues($product, $data['values'] ?? []);
        $this->applyVariants($product, $data['variants'] ?? []);

        $this->em->persist($product);
        $this->em->flush();
        $this->emitProductEvent('product.created', $product);

        $json = $this->serializer->serialize($product, 'json', ['groups' => ['product:read']]);

        return new JsonResponse($json, Response::HTTP_CREATED, [], true);
    }

    #[Route('/{id}', name: 'products_update', methods: ['PUT', 'PATCH'])]
    public function update(int $id, Request $request): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }

        $data = json_decode($request->getContent(), true) ?? [];
        if (isset($data['name'])) {
            $product->setName((string) $data['name']);
        }
        if (isset($data['family'])) {
            $product->setFamily((string) $data['family']);
        }
        if (isset($data['status'])) {
            $product->setStatus((string) $data['status']);
        }
        if (isset($data['values'])) {
            foreach ($product->getValues()->toArray() as $value) {
                $product->getValues()->removeElement($value);
                $this->em->remove($value);
            }
            $this->applyValues($product, $data['values']);
        }
        if (isset($data['variants'])) {
            foreach ($product->getVariants()->toArray() as $variant) {
                $product->getVariants()->removeElement($variant);
                $this->em->remove($variant);
            }
            $this->applyVariants($product, $data['variants']);
        }

        $product->touch();
        $this->em->flush();
        $this->emitProductEvent('product.updated', $product);

        $json = $this->serializer->serialize($product, 'json', ['groups' => ['product:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('/{id}', name: 'products_delete', methods: ['DELETE'])]
    public function delete(int $id): JsonResponse
    {
        $product = $this->products->find($id);
        if (!$product) {
            return $this->json(['error' => 'Product not found'], Response::HTTP_NOT_FOUND);
        }
        $sku = $product->getSku();
        $this->em->remove($product);
        $this->em->flush();

        $event = (new OutboxEvent())
            ->setType('product.deleted')
            ->setPayload(['sku' => $sku, 'id' => $id]);
        $this->em->persist($event);
        $this->em->flush();

        return $this->json(['deleted' => true]);
    }

    private function applyValues(Product $product, array $values): void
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

    private function applyVariants(Product $product, array $variants): void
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

    private function emitProductEvent(string $type, Product $product): void
    {
        $event = (new OutboxEvent())
            ->setType($type)
            ->setPayload([
                'id' => $product->getId(),
                'sku' => $product->getSku(),
                'name' => $product->getName(),
                'status' => $product->getStatus(),
                'family' => $product->getFamily(),
            ]);
        $this->em->persist($event);
        $this->em->flush();
    }
}
