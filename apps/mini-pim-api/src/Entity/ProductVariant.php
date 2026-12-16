<?php

namespace App\Entity;

use App\Repository\ProductVariantRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductVariantRepository::class)]
#[ORM\Table(name: 'product_variants')]
class ProductVariant
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'variants')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Product $parent = null;

    #[ORM\Column(length: 150, unique: true)]
    #[Groups(['product:read', 'product:write'])]
    private string $sku = '';

    /** JSON axes e.g. {"color":"red","size":"M"} */
    #[ORM\Column(type: 'json')]
    #[Groups(['product:read', 'product:write'])]
    private array $axes = [];

    public function getId(): ?int { return $this->id; }
    public function getParent(): ?Product { return $this->parent; }
    public function setParent(?Product $parent): self { $this->parent = $parent; return $this; }
    public function getSku(): string { return $this->sku; }
    public function setSku(string $sku): self { $this->sku = $sku; return $this; }
    public function getAxes(): array { return $this->axes; }
    public function setAxes(array $axes): self { $this->axes = $axes; return $this; }
}
