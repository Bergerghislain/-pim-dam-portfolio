<?php

namespace App\Controller;

use App\Entity\AttributeDefinition;
use App\Repository\AttributeDefinitionRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/attributes')]
class AttributeController extends AbstractController
{
    public function __construct(
        private readonly AttributeDefinitionRepository $attributes,
        private readonly EntityManagerInterface $em,
        private readonly SerializerInterface $serializer,
    ) {
    }

    #[Route('', name: 'attributes_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->attributes->findBy([], ['code' => 'ASC']);
        $json = $this->serializer->serialize($items, 'json', ['groups' => ['attribute:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('', name: 'attributes_create', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        if (!is_array($data) || empty($data['code']) || empty($data['label'])) {
            return $this->json(['error' => 'code and label are required'], Response::HTTP_BAD_REQUEST);
        }

        if ($this->attributes->findOneBy(['code' => $data['code']])) {
            return $this->json(['error' => 'Attribute code already exists'], Response::HTTP_CONFLICT);
        }

        $allowedTypes = ['text', 'number', 'boolean', 'select'];
        $type = (string) ($data['type'] ?? 'text');
        if (!in_array($type, $allowedTypes, true)) {
            return $this->json(['error' => 'Invalid attribute type', 'allowed' => $allowedTypes], Response::HTTP_BAD_REQUEST);
        }

        $attribute = (new AttributeDefinition())
            ->setCode((string) $data['code'])
            ->setLabel((string) $data['label'])
            ->setType($type)
            ->setLocalizable((bool) ($data['localizable'] ?? false))
            ->setScopable((bool) ($data['scopable'] ?? false));

        $this->em->persist($attribute);
        $this->em->flush();

        $json = $this->serializer->serialize($attribute, 'json', ['groups' => ['attribute:read']]);

        return new JsonResponse($json, Response::HTTP_CREATED, [], true);
    }
}
