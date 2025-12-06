<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class HashExistingPasswordsCommand extends Command
{
    protected static $defaultName = 'app:hash-passwords';

    private $entityManager;
    private $passwordHasher;

    public function __construct(EntityManagerInterface $entityManager, UserPasswordHasherInterface $passwordHasher)
    {
        $this->entityManager = $entityManager;
        $this->passwordHasher = $passwordHasher;

        parent::__construct();
    }

    protected function configure()
    {
        $this->setDescription('Hash existing plain text passwords');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $users = $this->entityManager->getRepository(User::class)->findAll();

        foreach ($users as $user) {
            // Si le mot de passe n'est pas déjà haché
            if ($user->getMdp() && !password_get_info($user->getMdp())['algo']) {
                $hashedPassword = $this->passwordHasher->hashPassword($user, $user->getMdp());
                $user->setMdp($hashedPassword);
            }
        }

        $this->entityManager->flush();

        $output->writeln('All passwords have been hashed successfully!');

        return Command::SUCCESS;
    }
}