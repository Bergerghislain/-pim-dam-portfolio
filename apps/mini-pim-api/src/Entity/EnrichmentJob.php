<?php

namespace App\Entity;

use App\Repository\EnrichmentJobRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: EnrichmentJobRepository::class)]
#[ORM\Table(name: 'enrichment_jobs')]
class EnrichmentJob
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['job:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 50)]
    #[Groups(['job:read'])]
    private string $status = 'pending';

    #[ORM\Column(type: 'json')]
    #[Groups(['job:read', 'job:write'])]
    private array $productIds = [];

    #[ORM\Column(type: 'json')]
    #[Groups(['job:read', 'job:write'])]
    private array $payload = [];

    #[ORM\Column(type: 'json', nullable: true)]
    #[Groups(['job:read'])]
    private ?array $result = null;

    #[ORM\Column]
    #[Groups(['job:read'])]
    private \DateTimeImmutable $createdAt;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): ?int { return $this->id; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): self { $this->status = $status; return $this; }
    public function getProductIds(): array { return $this->productIds; }
    public function setProductIds(array $productIds): self { $this->productIds = $productIds; return $this; }
    public function getPayload(): array { return $this->payload; }
    public function setPayload(array $payload): self { $this->payload = $payload; return $this; }
    public function getResult(): ?array { return $this->result; }
    public function setResult(?array $result): self { $this->result = $result; return $this; }
    public function getCreatedAt(): \DateTimeImmutable { return $this->createdAt; }
}
