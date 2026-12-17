<?php

namespace App\Tests\Functional;

use App\Entity\Administration;
use App\Entity\Calendar;
use App\Entity\Child;
use App\Entity\Creche;
use App\Entity\EmergencyContact;
use App\Entity\Family;
use App\Entity\Reservation;
use App\Entity\Schedule;
use App\Entity\Team;
use App\Entity\User;
use DateTime;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use ReflectionProperty;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * Rebuilds the schema and creates two complete, independent accounts sets (A and B):
 * a parent with family, child, emergency contact and registration file,
 * a nursery with calendar, schedule and team, and one pending request from A to nursery A.
 */
abstract class FunctionalTestCase extends WebTestCase
{
    protected KernelBrowser $client;
    protected EntityManagerInterface $entityManager;

    /** @var array<string, object> */
    protected array $data = [];

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        // dropSchema() ignores failed statements: without this, a foreign key can leave a table behind.
        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 0');
        $schemaTool->dropSchema($metadata);
        $connection->executeStatement('SET FOREIGN_KEY_CHECKS = 1');
        $schemaTool->createSchema($metadata);

        foreach (['A', 'B'] as $key) {
            $parent = $this->user("parent$key@test.local", 'ROLE_PARENT');
            $family = $this->fill(new Family(), ['user' => $parent]);
            $child = $this->fill(new Child(), ['family' => $family, 'childFirstname' => "Enfant$key"]);
            $emergency = $this->fill(new EmergencyContact(), ['family' => $family]);
            $file = $this->fill(new Administration(), ['parent' => $family]);

            $nurseryUser = $this->user("creche$key@test.local", 'ROLE_CRECHE');
            $creche = $this->fill(new Creche(), ['user' => $nurseryUser]);
            $calendar = $this->fill(new Calendar(), ['creche' => $creche]);
            $this->fill(new Schedule(), ['creche' => $creche]);
            $this->fill(new Team(), ['creche' => $creche]);

            $this->data += [
                "parent$key" => $parent, "family$key" => $family, "child$key" => $child,
                "emergency$key" => $emergency, "file$key" => $file,
                "crecheUser$key" => $nurseryUser, "creche$key" => $creche, "calendar$key" => $calendar,
            ];
        }

        $this->data['reservationA'] = $this->fill(new Reservation(), [
            'family' => $this->data['familyA'],
            'creche' => $this->data['crecheA'],
            'child' => $this->data['childA'],
            'calendar' => $this->data['calendarA'],
            'status' => 'en attente',
        ]);

        $this->entityManager->flush();
        // Reload from the database so inverse sides of the relations are populated.
        $this->entityManager->clear();
    }

    protected function id(string $key): int
    {
        $entity = $this->data[$key];

        return (int) $entity->getId(); // @phpstan-ignore-line method.notFound
    }

    private function user(string $email, string $role): User
    {
        return $this->fill(new User(), [
            'email' => $email,
            'roles' => [$role],
            'password' => 'not-used',
            'isVerified' => true,
        ]);
    }

    /**
     * Sets the given values, fills every other non-nullable column with a dummy value, persists.
     *
     * @template T of object
     * @param T $entity
     * @param array<string, mixed> $values
     * @return T
     */
    private function fill(object $entity, array $values): object
    {
        $metadata = $this->entityManager->getClassMetadata($entity::class);

        foreach ($metadata->getFieldNames() as $field) {
            if ($metadata->isIdentifier($field) || array_key_exists($field, $values) || $metadata->isNullable($field)) {
                continue;
            }
            $values[$field] = match ($metadata->getTypeOfField($field)) {
                'integer', 'smallint', 'bigint' => 1,
                'boolean' => false,
                'float', 'decimal' => 1.0,
                'json', 'array', 'simple_array' => [],
                'date', 'datetime', 'datetimetz', 'time' => new DateTime('2026-01-05 09:00'),
                'date_immutable', 'datetime_immutable' => new DateTimeImmutable('2026-01-05 09:00'),
                default => substr('t' . $field, 0, (int) ($metadata->getFieldMapping($field)->length ?? 255)),
            };
        }

        foreach ($values as $property => $value) {
            $reflection = new ReflectionProperty($entity, $property);
            $reflection->setValue($entity, $value);
        }

        $this->entityManager->persist($entity);

        return $entity;
    }
}
