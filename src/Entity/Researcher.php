<?php

namespace App\Entity;

use App\Enum\ResearcherStatus;
use App\Repository\ResearcherRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/** Professional profile of a user who carries out audits. */
#[ORM\Entity(repositoryClass: ResearcherRepository::class)]
#[ORM\Index(name: 'idx_researcher_status', columns: ['status'])]
class Researcher
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\OneToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $user;

    #[ORM\Column(type: Types::TEXT)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 3000)]
    private ?string $bio = null;

    #[ORM\Column(length: 500)]
    #[Assert\NotBlank]
    #[Assert\Length(max: 500)]
    private ?string $skills = null;

    #[ORM\Column(length: 500, nullable: true)]
    #[Assert\Length(max: 500)]
    private ?string $certifications = null;

    #[ORM\Column(length: 255)]
    private ?string $cvFilename = null;

    #[ORM\Column(length: 20, enumType: ResearcherStatus::class)]
    private ResearcherStatus $status = ResearcherStatus::Pending;

    /** @var Collection<int, ServicePackage> */
    #[ORM\ManyToMany(targetEntity: ServicePackage::class, inversedBy: 'researchers')]
    private Collection $packages;

    public function __construct(User $user)
    {
        $this->user = $user;
        $this->packages = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    /** "Ines G.": the only name visitors see, because security researchers can be targeted. */
    public function getPublicName(): string
    {
        return sprintf('%s %s.', $this->user->getFirstName(), mb_strtoupper(mb_substr((string) $this->user->getLastName(), 0, 1)));
    }

    public function getBio(): ?string
    {
        return $this->bio;
    }

    public function setBio(?string $bio): static
    {
        $this->bio = $bio;

        return $this;
    }

    public function getSkills(): ?string
    {
        return $this->skills;
    }

    public function setSkills(?string $skills): static
    {
        $this->skills = $skills;

        return $this;
    }

    public function getCertifications(): ?string
    {
        return $this->certifications;
    }

    public function setCertifications(?string $certifications): static
    {
        $this->certifications = $certifications;

        return $this;
    }

    public function getCvFilename(): ?string
    {
        return $this->cvFilename;
    }

    public function setCvFilename(string $cvFilename): static
    {
        $this->cvFilename = $cvFilename;

        return $this;
    }

    public function getStatus(): ResearcherStatus
    {
        return $this->status;
    }

    public function setStatus(ResearcherStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function isApproved(): bool
    {
        return ResearcherStatus::Approved === $this->status;
    }

    /** @return Collection<int, ServicePackage> */
    public function getPackages(): Collection
    {
        return $this->packages;
    }

    public function addPackage(ServicePackage $package): static
    {
        if (!$this->packages->contains($package)) {
            $this->packages->add($package);
        }

        return $this;
    }

    public function removePackage(ServicePackage $package): static
    {
        $this->packages->removeElement($package);

        return $this;
    }
}
