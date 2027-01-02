<?php

namespace App\Service;

use App\Entity\Scope;
use App\Entity\ServicePackage;
use App\Enum\ScopeType;
use App\Form\Model\BookingRequest;
use App\Repository\ResearcherRepository;
use App\Repository\ServicePackageRepository;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * The cart lives in the session, on the server. It holds numbers and the client's own answers, never entities.
 * The price kept here only serves to notice a change: the price to pay always comes from the database.
 *
 * @phpstan-type StoredTarget array{type: string, value: string, notes: string|null}
 * @phpstan-type StoredDetails array{startDate: string, researcher: int|null, scopes: list<StoredTarget>}
 * @phpstan-type StoredLine array{offer: int, seenPrice: string, details: StoredDetails|null}
 */
final readonly class CartService
{
    public const MAX_LINES = 10;
    private const SESSION_KEY = 'cart';

    public function __construct(
        private RequestStack $requestStack,
        private ServicePackageRepository $offers,
        private ResearcherRepository $researchers,
        private ValidatorInterface $validator,
    ) {
    }

    /** Returns the number of the new line, or null when the cart is full. */
    public function add(ServicePackage $offer): ?string
    {
        $stored = $this->read();
        if (\count($stored) >= self::MAX_LINES) {
            return null;
        }

        $lineId = bin2hex(random_bytes(4));
        $stored[$lineId] = ['offer' => (int) $offer->getId(), 'seenPrice' => (string) $offer->getPrice(), 'details' => null];
        $this->write($stored);

        return $lineId;
    }

    public function saveDetails(string $lineId, BookingRequest $details): void
    {
        $stored = $this->read();
        if (!isset($stored[$lineId]) || null === $details->startDate) {
            return;
        }

        $stored[$lineId]['details'] = [
            'startDate' => $details->startDate->format('Y-m-d'),
            'researcher' => $details->researcher?->getId(),
            'scopes' => array_values(array_map(static fn (Scope $scope): array => [
                'type' => (string) $scope->getType()?->value,
                'value' => (string) $scope->getValue(),
                'notes' => $scope->getNotes(),
            ], $details->scopes)),
        ];
        $this->write($stored);
    }

    public function remove(string $lineId): void
    {
        $stored = $this->read();
        unset($stored[$lineId]);
        $this->write($stored);
    }

    public function clear(): void
    {
        $this->requestStack->getSession()->remove(self::SESSION_KEY);
    }

    public function count(): int
    {
        return \count($this->read());
    }

    public function find(string $lineId): ?CartLine
    {
        $stored = array_intersect_key($this->read(), [$lineId => true]);

        return $this->load($stored)[0] ?? null;
    }

    /** @return list<CartLine> */
    public function lines(): array
    {
        return $this->load($this->read());
    }

    /**
     * What changed since the client last looked at the cart. Each change is announced once.
     *
     * @return list<string>
     */
    public function acknowledgeChanges(): array
    {
        $stored = $this->read();
        $offers = $this->offers->findVisibleByIds(array_column($stored, 'offer'));
        $changes = [];
        foreach ($stored as $lineId => $line) {
            $offer = $offers[$line['offer']] ?? null;
            if (null === $offer) {
                unset($stored[$lineId]);
                $changes[] = 'An audit is no longer available and was removed from your cart.';
            } elseif ($offer->getPrice() !== $line['seenPrice']) {
                $stored[$lineId]['seenPrice'] = (string) $offer->getPrice();
                $changes[] = sprintf('The price of “%s” changed from %s to %s TND.', $offer->getTitle(), $line['seenPrice'], $offer->getPrice());
            }
        }
        if ([] !== $changes) {
            $this->write($stored);
        }

        return $changes;
    }

    /**
     * @param array<string, StoredLine> $stored
     *
     * @return list<CartLine>
     */
    private function load(array $stored): array
    {
        $offers = $this->offers->findVisibleByIds(array_column($stored, 'offer'));
        $lines = [];
        foreach ($stored as $lineId => $line) {
            $offer = $offers[$line['offer']] ?? null;
            if (null === $offer) {
                continue;
            }
            $details = null === $line['details'] ? null : $this->loadDetails($line['details'], $offer);
            // Checked again: since the details were saved, the date may be too close or the researcher suspended.
            $isReady = null !== $details
                && $details->researcher?->getId() === $line['details']['researcher']
                && 0 === \count($this->validator->validate($details, groups: ['Default', 'start_date']));
            $lines[] = new CartLine($lineId, $offer, $details, $isReady);
        }

        return $lines;
    }

    /** @param StoredDetails $stored */
    private function loadDetails(array $stored, ServicePackage $offer): BookingRequest
    {
        $details = new BookingRequest();
        $details->startDate = new \DateTimeImmutable($stored['startDate']);
        $details->researcher = null === $stored['researcher'] ? null : $this->researchers->findPublicForOffer($stored['researcher'], $offer);
        $details->scopes = array_map(static fn (array $target): Scope => (new Scope())
            ->setType(ScopeType::from($target['type']))
            ->setValue($target['value'])
            ->setNotes($target['notes']), $stored['scopes']);
        // Details are only saved once the box is ticked.
        $details->authorizationAccepted = true;

        return $details;
    }

    /** @return array<string, StoredLine> */
    private function read(): array
    {
        return $this->requestStack->getSession()->get(self::SESSION_KEY, []);
    }

    /** @param array<string, StoredLine> $stored */
    private function write(array $stored): void
    {
        $this->requestStack->getSession()->set(self::SESSION_KEY, $stored);
    }
}
