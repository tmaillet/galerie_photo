<?php

namespace App\Command;

use App\Entity\Photo;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[When(env: 'dev')]
#[AsCommand(name: 'app:demo', description: 'Crée des galeries de démonstration')]
class DemoCommand
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserRepository $users,
        private readonly UserPasswordHasherInterface $hasher,
        #[Autowire('%app.upload_dir%')]
        private readonly string $uploadDir,
    ) {
    }

    public function __invoke(OutputInterface $output): int
    {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }

        foreach (['alice', 'bruno', 'chloe'] as $pseudo) {
            if ($this->users->findOneBy(['pseudo' => $pseudo])) {
                continue;
            }

            $user = (new User())->setPseudo($pseudo)->setEmail($pseudo.'@example.com')->setAge(30);
            $user->setPassword($this->hasher->hashPassword($user, 'demo1234'));
            $this->em->persist($user);

            for ($position = 1; $position <= 4; ++$position) {
                $filename = bin2hex(random_bytes(16)).'.jpg';
                $path = $this->uploadDir.'/'.$filename;
                $image = imagecreatetruecolor(600, 400);
                imagefill($image, 0, 0, imagecolorallocate($image, random_int(40, 200), random_int(40, 200), random_int(40, 200)));
                imagejpeg($image, $path);

                $this->em->persist((new Photo($user, $filename, filesize($path)))->setPosition($position));
            }
        }

        $this->em->flush();
        $output->writeln('Comptes : alice, bruno, chloe (@example.com), mot de passe demo1234');

        return 0;
    }
}
