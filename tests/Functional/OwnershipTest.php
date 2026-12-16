<?php

namespace App\Tests\Functional;

use App\Entity\Calendar;
use App\Entity\Child;
use App\Entity\Creche;
use App\Entity\Family;
use App\Entity\Reservation;
use App\Entity\User;
use DateTime;
use DateTimeImmutable;
use ReflectionProperty;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

/**
 * An account must never reach another account's family, children,
 * nursery or reservations (IDOR).
 */
final class OwnershipTest extends WebTestCase
{
    private KernelBrowser $client;
    private EntityManagerInterface $entityManager;

    /** @var array<string, object> */
    private array $data = [];

    protected function setUp(): void
    {
        $this->client = self::createClient();
        $this->entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $schemaTool = new SchemaTool($this->entityManager);
        $metadata = $this->entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool->dropSchema($metadata);
        $schemaTool->createSchema($metadata);

        foreach (['A', 'B'] as $key) {
            $parent = $this->user("parent$key@test.local", 'ROLE_PARENT');
            $family = $this->fill(new Family(), ['user' => $parent]);
            $child = $this->fill(new Child(), ['family' => $family]);

            $nurseryUser = $this->user("creche$key@test.local", 'ROLE_CRECHE');
            $creche = $this->fill(new Creche(), ['user' => $nurseryUser]);
            $calendar = $this->fill(new Calendar(), ['creche' => $creche]);

            $this->data += [
                "parent$key" => $parent, "family$key" => $family, "child$key" => $child,
                "crecheUser$key" => $nurseryUser, "creche$key" => $creche, "calendar$key" => $calendar,
            ];
        }

        $reservation = $this->fill(new Reservation(), [
            'family' => $this->data['familyA'],
            'creche' => $this->data['crecheA'],
            'child' => $this->data['childA'],
            'status' => 'en attente',
        ]);
        $this->data['reservationA'] = $reservation;

        $this->entityManager->flush();
    }

    public function testParentCannotOpenAnotherFamilysChild(): void
    {
        $this->client->loginUser($this->data['parentB']);
        $this->client->request('GET', $this->childUrl('A'));

        self::assertResponseStatusCodeSame(404);
    }

    public function testParentCanOpenOwnChild(): void
    {
        $this->client->loginUser($this->data['parentA']);
        $this->client->request('GET', $this->childUrl('A'));

        self::assertNotSame(404, $this->client->getResponse()->getStatusCode());
        self::assertNotSame(403, $this->client->getResponse()->getStatusCode());
    }

    public function testParentCannotEditAnotherFamily(): void
    {
        $this->client->loginUser($this->data['parentB']);
        $this->client->request('GET', '/parent/' . $this->data['familyA']->getId() . '/edit');

        self::assertResponseStatusCodeSame(404);
    }

    public function testChildListOnlyShowsOwnChildren(): void
    {
        $this->client->loginUser($this->data['parentB']);
        $this->client->request('GET', '/child/');

        $content = (string) $this->client->getResponse()->getContent();
        self::assertStringNotContainsString($this->data['childA']->getChildFirstname(), $content);
    }

    public function testChildCannotBeDeletedWithGetRequest(): void
    {
        $this->client->loginUser($this->data['parentA']);
        $this->client->request('GET', $this->childUrl('A') . '/delete');

        self::assertResponseStatusCodeSame(405);
    }

    public function testNurseryCannotAcceptAnotherNurserysRequest(): void
    {
        $this->client->loginUser($this->data['crecheUserB']);
        $this->client->request('GET', '/creche/demandes/accepter/' . $this->data['reservationA']->getId());

        self::assertResponseStatusCodeSame(404);
        self::assertSame('en attente', $this->reloadedReservationStatus());
    }

    public function testNurseryCanAcceptOwnRequest(): void
    {
        $this->client->loginUser($this->data['crecheUserA']);
        $this->client->request('GET', '/creche/demandes/accepter/' . $this->data['reservationA']->getId());

        self::assertResponseRedirects();
        self::assertSame('accepté', $this->reloadedReservationStatus());
    }

    public function testNurseryCannotEditAnotherNursery(): void
    {
        $this->client->loginUser($this->data['crecheUserB']);
        $this->client->request('GET', '/creche/gestion/info/' . $this->data['crecheA']->getId());

        self::assertResponseStatusCodeSame(404);
    }

    public function testParentCannotReachNurseryArea(): void
    {
        $this->client->loginUser($this->data['parentA']);
        $this->client->request('GET', '/creche/gestion/info/' . $this->data['crecheA']->getId());

        self::assertResponseStatusCodeSame(403);
    }

    public function testAnonymousIsSentToLogin(): void
    {
        $this->client->request('GET', '/child/');

        self::assertResponseRedirects();
        self::assertStringContainsString('/login', (string) $this->client->getResponse()->headers->get('Location'));
    }

    private function childUrl(string $key): string
    {
        return sprintf(
            '/child/parent/%d/child/%d',
            $this->data["family$key"]->getId(),
            $this->data["child$key"]->getId(),
        );
    }

    private function reloadedReservationStatus(): ?string
    {
        $this->entityManager->clear();

        return $this->entityManager->find(Reservation::class, $this->data['reservationA']->getId())?->getStatus();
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
                default => substr('t' . $field, 0, (int) ($metadata->getFieldMapping($field)['length'] ?? 255)),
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
