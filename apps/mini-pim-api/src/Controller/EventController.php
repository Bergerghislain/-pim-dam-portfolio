<?php

namespace App\Controller;

use App\Repository\OutboxEventRepository;
use App\Service\OutboxDispatcher;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;

#[Route('/api/events')]
class EventController extends AbstractController
{
    public function __construct(
        private readonly OutboxEventRepository $events,
        private readonly OutboxDispatcher $dispatcher,
        private readonly SerializerInterface $serializer,
    ) {
    }

    #[Route('', name: 'events_list', methods: ['GET'])]
    public function list(): JsonResponse
    {
        $items = $this->events->findBy([], ['createdAt' => 'DESC'], 100);
        $json = $this->serializer->serialize($items, 'json', ['groups' => ['event:read']]);

        return new JsonResponse($json, Response::HTTP_OK, [], true);
    }

    #[Route('/dispatch', name: 'events_dispatch', methods: ['POST'])]
    public function dispatch(Request $request): JsonResponse
    {
        $body = json_decode($request->getContent() ?: '{}', true) ?: [];
        $force = $request->query->getBoolean('force') || (bool) ($body['force'] ?? false);
        $dispatched = $this->dispatcher->dispatchPending(20, $force);

        return $this->json([
            'dispatched' => $dispatched,
            'webhookUrl' => $this->dispatcher->getWebhookUrl(),
        ]);
    }
}
