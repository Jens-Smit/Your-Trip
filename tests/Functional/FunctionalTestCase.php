<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Tests\Support\TestDestinationFactory;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

abstract class FunctionalTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = self::createClient();
        $this->clearRateLimiterCache();
        $this->createSchema();
    }

    private function clearRateLimiterCache(): void
    {
        foreach (['cache.app', 'cache.rate_limiter'] as $poolId) {
            $pool = self::getContainer()->get($poolId);
            \assert($pool instanceof \Psr\Cache\CacheItemPoolInterface);
            $pool->clear();
        }
    }

    protected function entityManager(): EntityManagerInterface
    {
        $doctrine = self::getContainer()->get('doctrine');
        \assert($doctrine instanceof ManagerRegistry);
        $entityManager = $doctrine->getManager();
        \assert($entityManager instanceof EntityManagerInterface);

        return $entityManager;
    }

    protected function seedDestination(): void
    {
        $entityManager = $this->entityManager();
        $destination = TestDestinationFactory::destination();
        $entityManager->persist($destination);

        foreach (TestDestinationFactory::places($destination) as $place) {
            $entityManager->persist($place);
        }

        foreach (TestDestinationFactory::activities($destination) as $activity) {
            $entityManager->persist($activity);
        }

        $entityManager->flush();
    }

    protected function createUser(string $email, string $plainPassword = 'SuperSicheresPasswort123'): User
    {
        $user = new User($email);
        $hasher = self::getContainer()->get(UserPasswordHasherInterface::class);
        \assert($hasher instanceof UserPasswordHasherInterface);

        $user->setPassword($hasher->hashPassword($user, $plainPassword));

        $repository = self::getContainer()->get(UserRepository::class);
        \assert($repository instanceof UserRepository);
        $repository->save($user);

        return $user;
    }

    protected function loginUser(User $user): void
    {
        $this->client->loginUser($user);
    }

    protected function csrfTokenFromForm(string $method, string $uri, string $selector = 'form input[name="_token"]'): string
    {
        $crawler = $this->client->request($method, $uri);
        $value = $crawler->filter($selector)->first()->attr('value');
        \assert(is_string($value));

        return $value;
    }

    private function createSchema(): void
    {
        $databaseFile = dirname(__DIR__, 2).'/var/test.db';
        if (is_file($databaseFile)) {
            unlink($databaseFile);
        }
        if (!is_dir(dirname($databaseFile))) {
            @mkdir(dirname($databaseFile), 0777, true);
        }

        $entityManager = $this->entityManager();
        $metadata = $entityManager->getMetadataFactory()->getAllMetadata();
        $schemaTool = new SchemaTool($entityManager);

        // When the suite runs against a persistent PostgreSQL test database
        // (CI integration run, AP-2) the schema must be reset between tests.
        try {
            $schemaTool->dropSchema($metadata);
        } catch (\Throwable) {
        }

        $schemaTool->createSchema($metadata);
    }
}
