<?php

namespace App\Security\Voter;

use App\Entity\Engagement;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Having the right role opens the building, this voter checks the key of the room (SEC-04).
 *
 * @extends Voter<string, Engagement>
 */
final class EngagementVoter extends Voter
{
    public const VIEW = 'MISSION_VIEW';
    public const EDIT = 'MISSION_EDIT';
    public const CANCEL = 'MISSION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $subject instanceof Engagement && \in_array($attribute, [self::VIEW, self::EDIT, self::CANCEL], true);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        // For now a mission belongs to its client only. Whether the status allows a change is checked by the services.
        return \in_array(User::ROLE_CLIENT, $user->getRoles(), true) && $subject->getClient()->getId() === $user->getId();
    }
}
