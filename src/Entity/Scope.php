<?php

namespace App\Entity;

use App\Enum\ScopeType;
use App\Repository\ScopeRepository;
use App\Validator\ValidTarget;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** One target the client allows the researcher to test. */
#[ORM\Entity(repositoryClass: ScopeRepository::class)]
#[ValidTarget]
class Scope
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'scopes')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Engagement $engagement = null;

    #[ORM\Column(length: 20, enumType: ScopeType::class)]
    #[Assert\NotNull]
    private ?ScopeType $type = null;

    #[ORM\Column(length: 255)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 255)]
    private ?string $value = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    #[Assert\Length(max: 2000)]
    private ?string $notes = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getEngagement(): ?Engagement
    {
        return $this->engagement;
    }

    public function setEngagement(Engagement $engagement): static
    {
        $this->engagement = $engagement;

        return $this;
    }

    public function getType(): ?ScopeType
    {
        return $this->type;
    }

    public function setType(?ScopeType $type): static
    {
        $this->type = $type;

        return $this;
    }

    public function getValue(): ?string
    {
        return $this->value;
    }

    public function setValue(?string $value): static
    {
        $this->value = $value;

        return $this;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): static
    {
        $this->notes = $notes;

        return $this;
    }
}
