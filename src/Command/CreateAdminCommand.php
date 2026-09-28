<?php

declare(strict_types=1);

namespace App\Command;

use App\Enum\UserRole;
use App\Exception\DuplicateEmailException;
use App\Exception\InvalidUserDataException;
use App\Repository\UserRepository;
use App\Service\UserCreationService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-admin',
    description: 'Creates an admin user. Fails if an admin already exists.',
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly UserCreationService $userCreationService,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('email', null, InputOption::VALUE_REQUIRED, 'Admin email address')
            ->addOption('password', null, InputOption::VALUE_REQUIRED, 'Admin password');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->userRepository->hasRole(UserRole::ADMIN)) {
            $io->error('An admin user already exists. Only one admin is permitted.');

            return Command::FAILURE;
        }

        $email    = $input->getOption('email');
        $password = $input->getOption('password');

        if (!\is_string($email) || $email === '' || !\is_string($password) || $password === '') {
            $io->error('Both --email and --password options are required.');

            return Command::FAILURE;
        }

        try {
            $user = $this->userCreationService->create($email, $password, UserRole::ADMIN);
        } catch (InvalidUserDataException | DuplicateEmailException $e) {
            $io->error($e->getMessage());

            return Command::FAILURE;
        }

        $io->success(\sprintf('Admin user "%s" created successfully.', $user->getEmail()));

        return Command::SUCCESS;
    }
}
