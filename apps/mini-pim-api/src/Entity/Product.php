<?php

namespace App\Entity;

use App\Repository\ProductRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: ProductRepository::class)]
#[ORM\Table(name: 'products')]
#[ORM\HasLifecycleCallbacks]
class Product
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['product:read', 'product:list'])]
    private ?int $id = null;

    #[ORM\Column(length: 150, unique: true)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private string $sku = '';

    #[ORM\Column(length: 255)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private string $name = '';

    #[ORM\Column(length: 100)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private string $family = 'default';

    #[ORM\Column(length: 50)]
    #[Groups(['product:read', 'product:write', 'product:list'])]
    private string $status = 'draft';

    /** @var Collection<int, ProductValue> */
    #[ORM\OneToMany(mappedBy: 'product', targetEntity: ProductValue::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['product:read'])]
    private Collection $values;

    /** @var Collection<int, ProductVariant> */
    #[ORM\OneToMany(mappedBy: 'parent', targetEntity: ProductVariant::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Groups(['product:read'])]
    private Collection $variants;

    #[ORM\Column]
    #[Groups(['product:read', 'product:list'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column]
    #[Groups(['product:read', 'product:list'])]
    private \DateTimeImmutable $updatedAt;

    public function __construct()
    {
        $this->values = new ArrayCollection();
        $this->variants = new ArrayCollection();
        $this->createdAt = new \DateTimeImmutable();
        $this->updatedAt = new \DateTimeImmutable();
    }

    #[ORM\PreUpdate]
    public function onPreUpdate(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getSku(): string
    {
        return $this->sku;
    }

    public function setSku(string $sku): self
    {
        $this->sku = $sku;

        return $this;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function getFamily(): string
    {
        return $this->family;
    }

    public function setFamily(string $family): self
    {
        $this->family = $family;

        return $this;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): self
    {
        $this->status = $status;

        return $this;
    }

    /** @return Collection<int, ProductValue> */
    public function getValues(): Collection
    {
        return $this->values;
    }

    public function addValue(ProductValue $value): self
    {
        if (!$this->values->contains($value)) {
            $this->values->add($value);
            $value->setProduct($this);
        }

        return $this;
    }

    /** @return Collection<int, ProductVariant> */
    public function getVariants(): Collection
    {
        return $this->variants;
    }

    public function addVariant(ProductVariant $variant): self
    {
        if (!$this->variants->contains($variant)) {
            $this->variants->add($variant);
            $variant->setParent($this);
        }

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): \DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function touch(): void
    {
        $this->updatedAt = new \DateTimeImmutable();
    }
}
