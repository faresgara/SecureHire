<?php

namespace App\Entity;

use App\Enum\EngagementStatus;
use App\Repository\EngagementRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * A booked mission: one client, one offer and, once assigned, one researcher.
 *
 * The client, offer, price and end date have no setter: they are fixed when the mission is booked.
 */
#[ORM\Entity(repositoryClass: EngagementRepository::class)]
#[ORM\Index(name: 'idx_engagement_status', columns: ['status'])]
#[ORM\Index(name: 'idx_engagement_created_at', columns: ['created_at'])]
class Engagement
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 20, unique: true)]
    private string $reference;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private User $client;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ServicePackage $package;

    #[ORM\ManyToOne]
    private ?Researcher $researcher = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $startDate;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    private \DateTimeImmutable $endDate;

    #[ORM\Column(length: 20, enumType: EngagementStatus::class)]
    private EngagementStatus $status = EngagementStatus::Pending;

    /** Copied from the offer, so a later price change does not rewrite past missions. */
    #[ORM\Column(type: Types::DECIMAL, precision: 10, scale: 3)]
    private string $totalPrice;

    #[ORM\Column]
    #[Assert\IsTrue(message: 'You must confirm that you are allowed to have these targets tested.')]
    private bool $authorizationAccepted = false;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    private \DateTimeImmutable $createdAt;

    /** @var Collection<int, Scope> */
    #[ORM\OneToMany(targetEntity: Scope::class, mappedBy: 'engagement', cascade: ['persist', 'remove'], orphanRemoval: true)]
    #[Assert\Valid]
    private Collection $scopes;

    /** @var Collection<int, Finding> */
    #[ORM\OneToMany(targetEntity: Finding::class, mappedBy: 'engagement', cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $findings;

    public function __construct(
        User $client,
        ServicePackage $package,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $createdAt = new \DateTimeImmutable(),
    ) {
        $price = $package->getPrice();
        $durationDays = $package->getDurationDays();
        if (null === $price || null === $durationDays) {
            throw new \LogicException('An offer needs a price and a duration before it can be booked.');
        }

        $this->client = $client;
        $this->package = $package;
        $this->totalPrice = $price;
        $this->startDate = $startDate->setTime(0, 0);
        $this->endDate = $this->startDate->modify("+$durationDays days");
        $this->createdAt = $createdAt;
        $this->reference = sprintf('SH-%s-%s', $createdAt->format('Y'), strtoupper(bin2hex(random_bytes(4))));
        $this->scopes = new ArrayCollection();
        $this->findings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getReference(): string
    {
        return $this->reference;
    }

    public function getClient(): User
    {
        return $this->client;
    }

    public function getPackage(): ServicePackage
    {
        return $this->package;
    }

    public function getResearcher(): ?Researcher
    {
        return $this->researcher;
    }

    public function setResearcher(?Researcher $researcher): static
    {
        $this->researcher = $researcher;

        return $this;
    }

    public function getStartDate(): \DateTimeImmutable
    {
        return $this->startDate;
    }

    public function getEndDate(): \DateTimeImmutable
    {
        return $this->endDate;
    }

    /** Moves the mission and keeps the duration that was booked, even if the offer changed since. */
    public function reschedule(\DateTimeImmutable $startDate): static
    {
        $bookedDays = (int) $this->startDate->diff($this->endDate)->days;
        $this->startDate = $startDate->setTime(0, 0);
        $this->endDate = $this->startDate->modify("+$bookedDays days");

        return $this;
    }

    public function getStatus(): EngagementStatus
    {
        return $this->status;
    }

    /** Reserved for the mission workflow and the demo data. Never call it from a controller. */
    public function setStatus(EngagementStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getTotalPrice(): string
    {
        return $this->totalPrice;
    }

    public function isAuthorizationAccepted(): bool
    {
        return $this->authorizationAccepted;
    }

    public function setAuthorizationAccepted(bool $authorizationAccepted): static
    {
        $this->authorizationAccepted = $authorizationAccepted;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /** @return Collection<int, Scope> */
    public function getScopes(): Collection
    {
        return $this->scopes;
    }

    public function addScope(Scope $scope): static
    {
        if (!$this->scopes->contains($scope)) {
            $this->scopes->add($scope);
            $scope->setEngagement($this);
        }

        return $this;
    }

    public function removeScope(Scope $scope): static
    {
        $this->scopes->removeElement($scope);

        return $this;
    }

    /** @return Collection<int, Finding> */
    public function getFindings(): Collection
    {
        return $this->findings;
    }

    public function addFinding(Finding $finding): static
    {
        if (!$this->findings->contains($finding)) {
            $this->findings->add($finding);
            $finding->setEngagement($this);
        }

        return $this;
    }

    public function removeFinding(Finding $finding): static
    {
        $this->findings->removeElement($finding);

        return $this;
    }
}
