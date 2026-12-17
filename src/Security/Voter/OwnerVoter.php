<?php

namespace App\Security\Voter;

use App\Entity\Administration;
use App\Entity\Calendar;
use App\Entity\Child;
use App\Entity\Creche;
use App\Entity\EmergencyContact;
use App\Entity\Family;
use App\Entity\Photo;
use App\Entity\Reservation;
use App\Entity\Schedule;
use App\Entity\Team;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Grants OWNER only to the account a resource belongs to:
 * family data to the parent account, nursery data to the nursery account,
 * a reservation to both its family and its nursery.
 *
 * @extends Voter<string, object>
 */
final class OwnerVoter extends Voter
{
    public const OWNER = 'OWNER';

    private const SUPPORTED = [
        Family::class,
        Creche::class,
        Child::class,
        EmergencyContact::class,
        Administration::class,
        Calendar::class,
        Schedule::class,
        Team::class,
        Photo::class,
        Reservation::class,
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        if (self::OWNER !== $attribute || !is_object($subject)) {
            return false;
        }

        foreach (self::SUPPORTED as $class) {
            if ($subject instanceof $class) {
                return true;
            }
        }

        return false;
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $user = $token->getUser();
        if (!$user instanceof User || null === $user->getId()) {
            return false;
        }

        foreach ($this->owners($subject) as $owner) {
            if ($owner instanceof User && $owner->getId() === $user->getId()) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<User|null>
     */
    private function owners(object $subject): array
    {
        return match (true) {
            $subject instanceof Family, $subject instanceof Creche => [$subject->getUser()],
            $subject instanceof Child, $subject instanceof EmergencyContact => [$subject->getFamily()?->getUser()],
            $subject instanceof Administration => [$subject->getParent()?->getUser()],
            $subject instanceof Calendar,
            $subject instanceof Schedule,
            $subject instanceof Team,
            $subject instanceof Photo => [$subject->getCreche()?->getUser()],
            $subject instanceof Reservation => [
                $subject->getFamily()?->getUser(),
                $subject->getCreche()?->getUser(),
            ],
            default => [],
        };
    }
}
