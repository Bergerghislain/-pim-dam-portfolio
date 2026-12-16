<?php

namespace App\Service;

use App\Entity\OutboxEvent;
use App\Entity\Product;
use App\Repository\OutboxEventRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;

final class OutboxDispatcher
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly OutboxEventRepository $events,
        private readonly LoggerInterface $logger,
        private readonly string $webhookUrl,
    ) {
    }

    public function record(string $type, array $payload): OutboxEvent
    {
        $event = (new OutboxEvent())
            ->setType($type)
            ->setPayload($payload);

        $this->em->persist($event);
        $this->em->flush();

        $this->logger->info('outbox.recorded', [
            'type' => $type,
            'id' => $event->getId(),
        ]);

        return $event;
    }

    public function recordProductEvent(string $type, Product $product): OutboxEvent
    {
        return $this->record($type, [
            'id' => $product->getId(),
            'sku' => $product->getSku(),
            'name' => $product->getName(),
            'status' => $product->getStatus(),
            'family' => $product->getFamily(),
        ]);
    }

    /**
     * @return list<array{id:int|null,type:string,status:string,httpStatus:?int}>
     */
    public function dispatchPending(int $limit = 20, bool $force = false): array
    {
        $pending = $this->events->findBy(['status' => 'pending'], ['createdAt' => 'ASC'], $limit);
        $results = [];

        foreach ($pending as $event) {
            $event->setAttempts($event->getAttempts() + 1);
            $httpStatus = $this->postWebhook($event);
            $ok = $httpStatus !== null && $httpStatus >= 200 && $httpStatus < 300;

            if ($ok) {
                $event->setStatus('dispatched');
            } elseif ($force) {
                // Demo/local convenience: mark delivered when downstream is offline.
                $event->setStatus('dispatched');
            } else {
                $event->setStatus($event->getAttempts() >= 3 ? 'failed' : 'pending');
            }

            $results[] = [
                'id' => $event->getId(),
                'type' => $event->getType(),
                'status' => $event->getStatus(),
                'httpStatus' => $httpStatus,
            ];

            $this->logger->info('outbox.dispatch', $results[array_key_last($results)]);
        }

        $this->em->flush();

        return $results;
    }

    private function postWebhook(OutboxEvent $event): ?int
    {
        try {
            $payload = json_encode([
                'id' => $event->getId(),
                'type' => $event->getType(),
                'payload' => $event->getPayload(),
                'createdAt' => $event->getCreatedAt()->format(DATE_ATOM),
            ], JSON_THROW_ON_ERROR);

            $ch = curl_init($this->webhookUrl);
            if ($ch === false) {
                return null;
            }

            curl_setopt_array($ch, [
                CURLOPT_POST => true,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'X-Outbox-Source: mini-pim'],
                CURLOPT_POSTFIELDS => $payload,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 3,
            ]);
            curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            return $status > 0 ? $status : null;
        } catch (\Throwable $e) {
            $this->logger->warning('outbox.webhook_error', ['error' => $e->getMessage()]);

            return null;
        }
    }

    public function getWebhookUrl(): string
    {
        return $this->webhookUrl;
    }
}
