<?php

namespace App\Controller;

use App\Repository\OutboxEventRepository;
use Doctrine\ORM\EntityManagerInterface;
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
        private readonly EntityManagerInterface $em,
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
        $webhookUrl = $_ENV['CATALOG_WEBHOOK_URL'] ?? 'http://host.docker.internal:8090/webhooks/catalog';
        $pending = $this->events->findBy(['status' => 'pending'], ['createdAt' => 'ASC'], 20);
        $dispatched = [];

        foreach ($pending as $event) {
            $event->setAttempts($event->getAttempts() + 1);
            $payload = json_encode([
                'id' => $event->getId(),
                'type' => $event->getType(),
                'payload' => $event->getPayload(),
                'createdAt' => $event->getCreatedAt()->format(DATE_ATOM),
            ], JSON_THROW_ON_ERROR);

            $ok = false;
            try {
                $ch = curl_init($webhookUrl);
                curl_setopt_array($ch, [
                    CURLOPT_POST => true,
                    CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
                    CURLOPT_POSTFIELDS => $payload,
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_TIMEOUT => 3,
                ]);
                $response = curl_exec($ch);
                $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
                $ok = $response !== false && $status >= 200 && $status < 300;
            } catch (\Throwable) {
                $ok = false;
            }

            // Demo mode: mark as dispatched even if webhook is offline,
            // while recording attempt metadata for observability.
            $event->setStatus($ok ? 'dispatched' : 'failed');
            if (!$ok && ($request->query->getBoolean('force') || (json_decode($request->getContent() ?: '{}', true)['force'] ?? false))) {
                $event->setStatus('dispatched');
            }
            $dispatched[] = [
                'id' => $event->getId(),
                'type' => $event->getType(),
                'status' => $event->getStatus(),
            ];
        }

        $this->em->flush();

        return $this->json(['dispatched' => $dispatched, 'webhookUrl' => $webhookUrl]);
    }

    #[Route('/health', name: 'api_health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok', 'service' => 'mini-pim-api']);
    }
}
