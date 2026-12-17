<?php

namespace App\Tests\Functional;

/**
 * Every page answers without an error, for every kind of visitor, and so do the links found on those pages.
 * Placeholders such as {familyA} are replaced by the id of the matching test entity.
 */
final class PagesSmokeTest extends FunctionalTestCase
{
    private const PUBLIC_PAGES = [
        '/',
        '/choix',
        '/login',
        '/register',
        '/reset-password',
    ];

    private const PARENT_PAGES = [
        '/parent/',
        '/parent/new',
        '/parent/{familyA}/edit',
        '/parent/{familyA}/menu-parent',
        '/parent/{familyA}/liste-de-recherches',
        '/parent/recherches',
        '/parent/filtres',
        '/parent/confirmation-inscription',
        '/parent/profil',
        '/parent/reservations',
        '/parent/{familyA}/dossiers-inscriptions',
        '/parent/dossiers-enfants',
        '/parent/dossiers-parents',
        '/parent/{familyA}/results/{crecheA}',
        '/parent/moyens-de-paiement',
        '/child/',
        '/child/{familyA}/new',
        '/child/parent/{familyA}/child/{childA}',
        '/child/parent/{familyA}/child/{childA}/edit',
        '/emergency-contact/',
        '/emergency-contact/parent/{familyA}/new',
        '/emergency-contact/parent/{familyA}/emergency/{emergencyA}',
        '/emergency-contact/parent/{familyA}/emergency/{emergencyA}/edit',
        '/adminfile/',
        '/adminfile/add',
        '/adminfile/{fileA}/edit',
        '/adminfile/{familyA}/file/{fileA}',
    ];

    private const NURSERY_PAGES = [
        '/creche/inscription',
        '/creche/gestion/{crecheA}',
        '/creche/gestion/info/{crecheA}',
        '/creche/gestion/planning/{crecheA}',
        '/creche/gestion/photo/{crecheA}',
        '/creche/gestion/equipe/{crecheA}',
        '/creche/requests/{crecheA}',
        '/creche/gestion/agenda/{crecheA}',
        '/creneaux',
        '/calendar/',
        '/calendar/new',
        '/calendar/{calendarA}',
        '/calendar/{calendarA}/edit',
        '/administration',
    ];

    public function testPublicPages(): void
    {
        $this->assertPagesWork(null, self::PUBLIC_PAGES);
    }

    public function testParentPages(): void
    {
        $this->assertPagesWork('parentA', self::PARENT_PAGES);
    }

    public function testNurseryPages(): void
    {
        $this->assertPagesWork('crecheUserA', self::NURSERY_PAGES);
    }

    private const MAX_FOLLOWED_LINKS = 150;

    /**
     * @param list<string> $pages
     */
    private function assertPagesWork(?string $account, array $pages): void
    {
        $this->client->catchExceptions(true);
        if ($account !== null) {
            $this->client->loginUser($this->data[$account]);
        }

        $listed = array_map(
            fn (string $page): string => (string) preg_replace_callback(
                '/\{(\w+)\}/',
                fn (array $match): string => (string) $this->id($match[1]),
                $page
            ),
            $pages
        );
        $queue = $listed;
        $seen = array_fill_keys($listed, true);
        $failures = [];

        while ($queue !== [] && count($seen) <= self::MAX_FOLLOWED_LINKS) {
            $url = array_shift($queue);
            $this->client->request('GET', $url);
            $status = $this->client->getResponse()->getStatusCode();
            // A followed link may lead to another role's area (403): only listed pages must be reachable.
            $tolerated = !in_array($url, $listed, true) && $status === 403;
            if ($status >= 400 && !$tolerated) {
                $failures[] = sprintf('%s → %d %s', $url, $status, $this->errorTitle());
                continue;
            }
            foreach ($this->internalLinks() as $link) {
                if (!isset($seen[$link])) {
                    $seen[$link] = true;
                    $queue[] = $link;
                }
            }
        }

        self::assertSame([], $failures, 'Pages in error for ' . ($account ?? 'anonymous'));
    }

    /**
     * @return list<string>
     */
    private function internalLinks(): array
    {
        $response = $this->client->getResponse();
        if (!$response->isSuccessful() || !str_contains((string) $response->headers->get('Content-Type'), 'html')) {
            return [];
        }

        $links = [];
        foreach ($this->client->getCrawler()->filter('a[href]')->extract(['href']) as $href) {
            $path = (string) parse_url($href, PHP_URL_PATH);
            $host = parse_url($href, PHP_URL_HOST);
            if ($path === '' || !str_starts_with($path, '/') || ($host !== null && $host !== 'localhost')) {
                continue;
            }
            if (preg_match('#^/(logout|_|build/|uploads/|images/)#', $path) === 1) {
                continue;
            }
            $links[] = $path;
        }

        return $links;
    }

    private function errorTitle(): string
    {
        $title = $this->client->getCrawler()->filter('title');

        return $title->count() > 0 ? trim(preg_replace('/\s+/', ' ', $title->text()) ?? '') : '';
    }
}
