<?php

namespace App\Entity;

use App\Repository\AttributeDefinitionRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Annotation\Groups;

#[ORM\Entity(repositoryClass: AttributeDefinitionRepository::class)]
#[ORM\Table(name: 'attribute_definitions')]
class AttributeDefinition
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['attribute:read', 'product:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 100, unique: true)]
    #[Groups(['attribute:read', 'attribute:write', 'product:read'])]
    private string $code = '';

    #[ORM\Column(length: 255)]
    #[Groups(['attribute:read', 'attribute:write', 'product:read'])]
    private string $label = '';

    /** text|number|boolean|select */
    #[ORM\Column(length: 50)]
    #[Groups(['attribute:read', 'attribute:write', 'product:read'])]
    private string $type = 'text';

    #[ORM\Column]
    #[Groups(['attribute:read', 'attribute:write', 'product:read'])]
    private bool $localizable = false;

    #[ORM\Column]
    #[Groups(['attribute:read', 'attribute:write', 'product:read'])]
    private bool $scopable = false;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getCode(): string
    {
        return $this->code;
    }

    public function setCode(string $code): self
    {
        $this->code = $code;

        return $this;
    }

    public function getLabel(): string
    {
        return $this->label;
    }

    public function setLabel(string $label): self
    {
        $this->label = $label;

        return $this;
    }

    public function getType(): string
    {
        return $this->type;
    }

    public function setType(string $type): self
    {
        $this->type = $type;

        return $this;
    }

    public function isLocalizable(): bool
    {
        return $this->localizable;
    }

    public function setLocalizable(bool $localizable): self
    {
        $this->localizable = $localizable;

        return $this;
    }

    public function isScopable(): bool
    {
        return $this->scopable;
    }

    public function setScopable(bool $scopable): self
    {
        $this->scopable = $scopable;

        return $this;
    }
}
