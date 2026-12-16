<?php

namespace App\Entity;

use App\Repository\OutboxEventRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: OutboxEventRepository::class)]
#[ORM\Table(name: 'outbox_events')]
class OutboxEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['event:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100)]
    #[Groups(['event:read'])]
    private string $type = '';

    #[ORM\Column(type: 'json')]
    #[Groups(['event:read'])]
    private array $payload = [];

    #[ORM\Column(length: 50)]
    #[Groups(['event:read'])]
    private string $status = 'pending';

    #[ORM\Column]
    #[Groups(['event:read'])]
    private int $attempts = 0;

    #[ORM\Column]
    #[Groups(['event:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getType(): string { return $this->type; }
    public function setType(string $type): self { $this->type = $type; return $this; }
    public function getPayload(): array { return $this->payload; }
    public function setPayload(array $payload): self { $this->payload = $payload; return $this; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getAttempts(): int { return $this->attempts; }
    public function setAttempts(int $attempts): self { $this->attempts = $attempts; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
