<?php

namespace App\Entity;

use App\Repository\ProductValueRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductValueRepository::class)]
#[ORM\Table(name: 'product_values')]
class ProductValue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:read'])]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'values')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Product $product = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['product:read'])]
    private ?AttributeDefinition $attribute = null;

    #[ORM\Column(type: 'text')]
    #[Groups(['product:read', 'product:write'])]
    private string $data = '';

    #[ORM\Column(length: 10, nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?string $locale = null;

    #[ORM\Column(length: 50, nullable: true)]
    #[Groups(['product:read', 'product:write'])]
    private ?string $scope = null;

    public function getId(): ?int { return $this->id; }
    public function getProduct(): ?Product { return $this->product; }
    public function setProduct(?Product $product): self { $this->product = $product; return $this; }
    public function getAttribute(): ?AttributeDefinition { return $this->attribute; }
    public function setAttribute(?AttributeDefinition $attribute): self { $this->attribute = $attribute; return $this; }
    public function getData(): string { return $this->data; }
    public function setData(string $data): self { $this->data = $data; return $this; }
    public function getLocale(): ?string { return $this->locale; }
    public function setLocale(?string $locale): self { $this->locale = $locale; return $this; }
    public function getScope(): ?string { return $this->scope; }
    public function setScope(?string $scope): self { $this->scope = $scope; return $this; }
}
