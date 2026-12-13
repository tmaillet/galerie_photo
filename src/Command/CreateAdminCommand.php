<?php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Crée un compte administrateur avec un mot de passe généré')]
class CreateAdminCommand
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
    }

    public function __invoke(
        OutputInterface $output,
        #[Argument('Adresse e-mail')] string $email,
        #[Argument('Pseudo')] string $pseudo,
    ): int {
        $password = bin2hex(random_bytes(8));

        $admin = (new User())->setEmail($email)->setPseudo($pseudo)->setRoles(['ROLE_ADMIN']);
        $admin->setPassword($this->hasher->hashPassword($admin, $password));

        $this->em->persist($admin);
        $this->em->flush();

        $output->writeln(\sprintf('Administrateur créé : %s, mot de passe : %s', $email, $password));

        return Command::SUCCESS;
    }
}
