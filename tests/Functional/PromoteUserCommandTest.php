<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class PromoteUserCommandTest extends FunctionalTestCase
{
    public function testPromotesExistingUserAndIsIdempotent(): void
    {
        $this->createUser('future-admin@example.com');
        $tester = $this->createCommandTester();

        $tester->execute(['email' => 'future-admin@example.com']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('ROLE_ADMIN', $tester->getDisplay());
        $this->entityManager()->clear();
        $repository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        $user = $repository->findByEmail('future-admin@example.com');
        self::assertNotNull($user);
        self::assertContains('ROLE_ADMIN', $user->getRoles());

        $tester->execute(['email' => 'future-admin@example.com']);

        self::assertSame(Command::SUCCESS, $tester->getStatusCode());
        self::assertStringContainsString('bereits ROLE_ADMIN', $tester->getDisplay());
    }

    public function testDoesNotCreateUnknownUser(): void
    {
        $tester = $this->createCommandTester();

        $tester->execute(['email' => 'missing@example.com']);

        self::assertSame(Command::FAILURE, $tester->getStatusCode());
        self::assertStringContainsString('/register', $tester->getDisplay());
        $repository = self::getContainer()->get(UserRepository::class);
        self::assertInstanceOf(UserRepository::class, $repository);
        self::assertNull($repository->findByEmail('missing@example.com'));
    }

    public function testRejectsInvalidEmail(): void
    {
        $tester = $this->createCommandTester();

        $tester->execute(['email' => 'not-an-email']);

        self::assertSame(Command::INVALID, $tester->getStatusCode());
    }

    private function createCommandTester(): CommandTester
    {
        $kernel = static::createKernel();
        $kernel->boot();
        $application = new Application($kernel);

        return new CommandTester($application->find('app:user:promote'));
    }
}
