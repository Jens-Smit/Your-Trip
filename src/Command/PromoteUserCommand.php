<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:user:promote',
    description: 'Grants ROLE_ADMIN to an existing user without handling credentials.',
)]
final class PromoteUserCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Email address of an existing user.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $email = $input->getArgument('email');
        if (!is_string($email) || filter_var(trim($email), FILTER_VALIDATE_EMAIL) === false) {
            $output->writeln('<error>Bitte eine gueltige E-Mail-Adresse angeben.</error>');

            return Command::INVALID;
        }

        $email = trim($email);
        $user = $this->userRepository->findByEmail($email);
        if ($user === null) {
            $output->writeln('<error>Kein Benutzer mit dieser E-Mail-Adresse gefunden. Bitte zuerst über /register registrieren.</error>');

            return Command::FAILURE;
        }

        if (in_array('ROLE_ADMIN', $user->getRoles(), true)) {
            $output->writeln(sprintf('<info>%s hat bereits ROLE_ADMIN.</info>', OutputFormatter::escape($email)));

            return Command::SUCCESS;
        }

        $user->setRoles([...$user->getRoles(), 'ROLE_ADMIN']);
        $this->userRepository->save($user);
        $output->writeln(sprintf('<info>ROLE_ADMIN für %s aktiviert.</info>', OutputFormatter::escape($email)));

        return Command::SUCCESS;
    }
}
