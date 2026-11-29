<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\TripPlanningSession;
use App\Repository\TripPlanningSessionRepository;

/**
 * AP-3/AP-5: fallback transparency in the UI and per-context limits for
 * anonymous planning sessions (cache-based, no persistent personal data).
 */
final class PlanTransparencyAndLimitsTest extends FunctionalTestCase
{
    public function testFallbackDraftIsLabelledTransparently(): void
    {
        $this->seedDestination();
        $token = $this->submitValidPlanForm();

        $this->client->request('GET', '/plan/'.$token);

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('.flash-warning', 'deterministischer Fallback');
        self::assertStringContainsString('Luftlinien-Sch', (string) $this->client->getResponse()->getContent());

        $session = $this->findSession($token);
        self::assertFalse($session->usedAi());
    }

    public function testEleventhSessionPerContextIsRejected(): void
    {
        $this->seedDestination();

        for ($i = 0; $i < 10; ++$i) {
            $token = $this->submitValidPlanForm();
            self::assertNotSame('', $token);
        }

        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationSlug]'] = 'lissabon';
        $this->client->submit($form);
        $this->client->followRedirect();

        self::assertSelectorTextContains('.flash-error', 'Zu viele Planungssitzungen');
    }

    public function testAiGenerationLimitSwitchesToFallbackTransparently(): void
    {
        $this->seedDestination();

        $rateLimiter = self::getContainer()->get(\App\Security\RateLimiter::class);
        \assert($rateLimiter instanceof \App\Security\RateLimiter);
        for ($i = 0; $i < 10; ++$i) {
            self::assertTrue($rateLimiter->allow('ai_generation.127.0.0.1', 10, 86400));
        }

        $token = $this->submitValidPlanForm();

        $session = $this->findSession($token);
        self::assertFalse($session->aiAllowed(), 'Nach dem Limit darf der Anbieter nicht mehr aufgerufen werden.');
        self::assertSame('completed', $session->getStatus());
    }

    private function submitValidPlanForm(): string
    {
        $crawler = $this->client->request('GET', '/plan/new');
        $form = $crawler->selectButton('Reise planen')->form();
        $form['trip_planning_request[destinationSlug]'] = 'lissabon';
        $form['trip_planning_request[startDate]'] = '2026-06-01';
        $form['trip_planning_request[endDate]'] = '2026-06-03';
        $form['trip_planning_request[adults]'] = '2';
        $form['trip_planning_request[children]'] = '0';

        $this->client->submit($form);
        self::assertResponseRedirects();
        $location = (string) $this->client->getResponse()->headers->get('Location');

        return (string) preg_replace('#^/plan/([a-f0-9]{64})$#', '$1', $location);
    }

    private function findSession(string $token): TripPlanningSession
    {
        $repository = self::getContainer()->get(TripPlanningSessionRepository::class);
        \assert($repository instanceof TripPlanningSessionRepository);
        $session = $repository->findOneByToken($token);
        \assert($session instanceof TripPlanningSession);

        return $session;
    }
}
