<?php

namespace App\Form\Model;

use App\Entity\Researcher;
use App\Entity\Scope;
use Symfony\Component\Validator\Constraints as Assert;

/** What a client decides when booking or editing a mission. There is no price, status or client here, so nobody can set them. */
final class BookingRequest
{
    public const MIN_DAYS_AHEAD = 7;
    public const MAX_DAYS_AHEAD = 180;
    public const MAX_TARGETS = 20;

    /** The group is skipped when a client edits a mission without moving its date. */
    #[Assert\NotNull(message: 'Please choose a date.')]
    #[Assert\Range(
        notInRangeMessage: 'Please choose a date between '.self::MIN_DAYS_AHEAD.' and '.self::MAX_DAYS_AHEAD.' days from today.',
        min: 'today +'.self::MIN_DAYS_AHEAD.' days',
        max: 'today +'.self::MAX_DAYS_AHEAD.' days',
        groups: ['start_date'],
    )]
    public ?\DateTimeImmutable $startDate = null;

    public ?Researcher $researcher = null;

    /** @var array<int, Scope> */
    #[Assert\Count(
        min: 1,
        max: self::MAX_TARGETS,
        minMessage: 'Add at least one target.',
        maxMessage: 'A mission can have {{ limit }} targets at most.',
    )]
    #[Assert\Valid]
    public array $scopes = [];

    #[Assert\IsTrue(message: 'You must confirm that you are allowed to have these targets tested.')]
    public bool $authorizationAccepted = false;
}
