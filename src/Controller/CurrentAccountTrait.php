<?php

namespace App\Controller;

use App\Entity\Creche;
use App\Entity\Family;
use App\Entity\User;

/**
 * The family or nursery of the logged-in account: lists must only show its own data.
 */
trait CurrentAccountTrait
{
    private function currentFamily(): ?Family
    {
        $user = $this->getUser();

        return $user instanceof User ? $user->getFamily() : null;
    }

    private function currentCreche(): ?Creche
    {
        $user = $this->getUser();

        return $user instanceof User ? $user->getCreche() : null;
    }
}
