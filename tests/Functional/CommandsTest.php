<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\Repository\DestinationRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;

final class CommandsTest extends FunctionalTestCase
{
    public function testImportIsIdempotentAndKeepsExistingRecordsWithoutForce(): void
    {
        self::assertNotNull(self::$kernel);
        $command = (new Application(self::$kernel))->find('app:content:import');

        $importFile = tempnam(sys_get_temp_dir(), 'import').'.json';
        file_put_contents($importFile, (string) json_encode([
            'destinations' => [
                [
                    'slug' => 'import-test',
                    'name' => 'Import Teststadt',
                    'country' => 'Testland',
                    'tagline' => 'Testtagline',
                    'description' => 'Testbeschreibung',
                    'bestSeason' => 'Mai',
                ],
            ],
        ]));

        $tester = new CommandTester($command);
        $tester->execute(['file' => $importFile]);

        self::assertSame(0, $tester->getStatusCode());
        self::assertStringContainsString('angelegt', $tester->getDisplay());

        $repository = self::getContainer()->get(DestinationRepository::class);
        \assert($repository instanceof DestinationRepository);

        $destination = $repository->findOneBy(['slug' => 'import-test']);
        self::assertNotNull($destination);
        self::assertFalse($destination->isPublished(), 'Import bleibt zunaechst unveroeffentlicht');

        $tester = new CommandTester($command);
        $tester->execute(['file' => $importFile]);
        self::assertStringContainsString('existiert bereits', $tester->getDisplay());

        $repository->createQueryBuilder('d')->delete()->getQuery()->execute();
        unlink($importFile);
    }

    public function testPromoteGrantsAndRemovesAdminRole(): void
    {
        $this->createUser('promote@example.com');

        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $command = $application->find('app:user:promote');

        $tester = new CommandTester($command);
        $tester->setInputs(['ja']);
        $tester->execute(['email' => 'promote@example.com']);
        self::assertSame(0, $tester->getStatusCode());

        $userRepository = self::getContainer()->get(UserRepository::class);
        \assert($userRepository instanceof UserRepository);
        $promotedUser = $userRepository->findByEmail('promote@example.com');
        self::assertNotNull($promotedUser);
        self::assertContains('ROLE_ADMIN', $promotedUser->getRoles());

        $tester = new CommandTester($command);
        $tester->setInputs(['ja']);
        $tester->execute(['email' => 'promote@example.com', '--demote' => true]);
        $demotedUser = $userRepository->findByEmail('promote@example.com');
        self::assertNotNull($demotedUser);
        self::assertNotContains('ROLE_ADMIN', $demotedUser->getRoles());
    }

    public function testDeploymentCheckFailsOutsideProductionEnvironment(): void
    {
        self::assertNotNull(self::$kernel);
        $application = new Application(self::$kernel);
        $command = $application->find('app:deployment:check');

        $tester = new CommandTester($command);
        $tester->execute([]);
        $display = $tester->getDisplay();

        self::assertSame(1, $tester->getStatusCode(), 'Deployment-Check muss ausserhalb von prod fehlschlagen');
        self::assertStringContainsString('APP_ENV ist prod', $display);
        self::assertStringContainsString('AFFILIATE_ENCRYPTION_KEY', $display);
    }
}
