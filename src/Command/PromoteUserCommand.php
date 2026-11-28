<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

/**
 * Secure ROLE_ADMIN assignment: admins are never created implicitly, they
 * must exist as registered users and are promoted explicitly by an operator
 * with shell access. Supports promotion and demotion.
 */
#[AsCommand(name: 'app:user:promote', description: 'Grants or removes ROLE_ADMIN for an existing user.')]
final class PromoteUserCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'E-Mail of the existing user')
            ->addOption('demote', null, InputOption::VALUE_NONE, 'Remove ROLE_ADMIN instead of granting it');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $emailArgument = $input->getArgument('email');
        $email = is_string($emailArgument) ? $emailArgument : '';
        $user = $this->userRepository->findByEmail($email);

        if ($user === null) {
            $output->writeln(sprintf('<error>Kein Benutzer mit der E-Mail "%s" gefunden. Registriere den Benutzer zuerst ueber /register.</error>', $email));

            return Command::FAILURE;
        }

        $demote = (bool) $input->getOption('demote');
        $roles = $user->getRoles();
        $hasAdmin = in_array('ROLE_ADMIN', $roles, true);

        if (!$demote && $hasAdmin) {
            $output->writeln(sprintf('Benutzer "%s" ist bereits Administrator.', $email));

            return Command::SUCCESS;
        }

        if ($demote && !$hasAdmin) {
            $output->writeln(sprintf('Benutzer "%s" ist kein Administrator.', $email));

            return Command::SUCCESS;
        }

        $roles = array_values(array_unique(array_filter($roles, static fn (string $role): bool => $role !== 'ROLE_ADMIN' && $role !== 'ROLE_USER')));

        if (!$demote) {
            $roles[] = 'ROLE_ADMIN';
        }

        $user->setRoles($roles);

        /** @var \Symfony\Component\Console\Helper\QuestionHelper $helper */
        $helper = $this->getHelper('question');
        $confirmation = new Question('Bestaetige mit "ja": ', '');
        $answer = $helper->ask($input, $output, $confirmation);

        if (!is_string($answer) || mb_strtolower(trim($answer)) !== 'ja') {
            $output->writeln('Abgebrochen, keine Aenderung.');

            return Command::SUCCESS;
        }

        $this->userRepository->save($user);
        $output->writeln(sprintf('<info>ROLE_ADMIN %s fuer "%s".</info>', $demote ? 'entfernt' : 'gesetzt', $email));

        return Command::SUCCESS;
    }
}
