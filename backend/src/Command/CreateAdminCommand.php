<?php

namespace App\Command;

use App\Document\User;
use Doctrine\ODM\MongoDB\DocumentManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
  name: 'app:create-admin',
  description: 'Create or promote a user to ROLE_ADMIN'
)]
class CreateAdminCommand extends Command
{
    public function __construct(
        private DocumentManager $dm,
        private UserPasswordHasherInterface $hasher
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Admin email')
            ->addArgument(
              'password',
              InputArgument::OPTIONAL,
              'Password (ignored if user already exists)'
            )
            ->addArgument('name', InputArgument::OPTIONAL, 'Full name', 'Admin');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $email    = $input->getArgument('email');
        $password = $input->getArgument('password');
        $name     = $input->getArgument('name');

        $user = $this->dm->getRepository(User::class)
          ->findOneBy(['email' => $email]);

        if ($user) {
            $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
            $this->dm->flush();
            $io->success("User {$email} promoted to ROLE_ADMIN.");
            return Command::SUCCESS;
        }

        if (!$password) {
            $io->error('Password is required when creating a new admin user.');
            return Command::FAILURE;
        }

        $user = new User();
        $user->setName($name);
        $user->setEmail($email);
        $user->setRoles(['ROLE_USER', 'ROLE_ADMIN']);
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->dm->persist($user);
        $this->dm->flush();

        $io->success("Admin user {$email} created successfully.");
        return Command::SUCCESS;
    }
}
