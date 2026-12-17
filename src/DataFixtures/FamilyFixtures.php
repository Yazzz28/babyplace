<?php

namespace App\DataFixtures;

use App\Entity\User;
use Faker\Factory;
use App\Entity\Family;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;

class FamilyFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        for ($i = 0; $i < 2; $i++) {
            $family = new Family();
            $family->setUser($this->getReference('user_' . $i, User::class));
            $family->setLastname($faker->lastName());
            $family->setFirstname($faker->firstName());
            $family->setAddress($faker->streetAddress());
            $family->setPostalCode($faker->postcode());
            $family->setCity($faker->city());
            $family->setPhone('0666666666');
            $this->addReference('family_' . $i, $family);
            $manager->persist($family);
        }
            $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            UserFixtures::class,
        ];
    }
}
