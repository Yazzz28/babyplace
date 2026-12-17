<?php

namespace App\DataFixtures;

use DateTimeImmutable;
use App\Entity\Creche;
use Faker\Factory;
use App\Entity\Calendar;
use Doctrine\Persistence\ObjectManager;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;

class CalendarFixtures extends Fixture implements DependentFixtureInterface
{
    public function load(ObjectManager $manager): void
    {
        $faker = Factory::create('fr_FR');

        for ($i = 0; $i < 10; $i++) {
            $calendar = new Calendar();
            $calendar->setCreche($this->getReference('creche_1', Creche::class));
            $calendar->setTitle($faker->sentence());
            $this->addReference('calendar_' . $i, $calendar);

            $startDate = $faker->dateTimeThisMonth();
            $endDate = $faker->dateTimeBetween($startDate, $startDate->format('Y-m-d H:i:s') . ' +7 days');

            $calendar->setStart(DateTimeImmutable::createFromMutable($startDate));
            $calendar->setEnd(DateTimeImmutable::createFromMutable($endDate));
            $calendar->setDescription($faker->text());
            $calendar->setAllDay($faker->boolean());
            $calendar->setBackgroundColor($faker->hexColor());
            $calendar->setTextColor($faker->hexColor());

            $manager->persist($calendar);
        }

        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [
            CrecheFixtures::class,
        ];
    }
}
