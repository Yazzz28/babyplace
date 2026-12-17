<?php

namespace App\Tests\Functional;

use App\Entity\Reservation;

/**
 * An account must never reach another account's family, children,
 * nursery or reservations (IDOR).
 */
final class OwnershipTest extends FunctionalTestCase
{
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
        $this->client->request('POST', '/creche/demandes/accepter/' . $this->id('reservationA'), [
            '_token' => 'any',
        ]);

        self::assertResponseStatusCodeSame(404);
        self::assertSame('en attente', $this->reloadedReservationStatus());
    }

    public function testNurseryCanAcceptOwnRequest(): void
    {
        $this->client->loginUser($this->data['crecheUserA']);
        $crawler = $this->client->request('GET', '/creche/requests/' . $this->id('crecheA'));
        $this->client->submit($crawler->selectButton('Accepter')->form());

        self::assertResponseRedirects('/creche/requests/' . $this->id('crecheA'));
        self::assertSame('accepté', $this->reloadedReservationStatus());
    }

    public function testRequestStatusCannotChangeWithGetRequest(): void
    {
        $this->client->loginUser($this->data['crecheUserA']);
        $this->client->request('GET', '/creche/demandes/accepter/' . $this->id('reservationA'));

        self::assertResponseStatusCodeSame(405);
        self::assertSame('en attente', $this->reloadedReservationStatus());
    }

    public function testRequestStatusCannotChangeWithoutValidToken(): void
    {
        $this->client->loginUser($this->data['crecheUserA']);
        $this->client->request('POST', '/creche/demandes/refuser/' . $this->id('reservationA'), [
            '_token' => 'forged',
        ]);

        self::assertResponseStatusCodeSame(403);
        self::assertSame('en attente', $this->reloadedReservationStatus());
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
}
