<?php

namespace App\Repository;

use App\Entity\Photo;
use App\Entity\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/** @extends ServiceEntityRepository<User> */
class UserRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, User::class);
    }

    /** @return list<User> */
    public function findWithPublishedPhotos(): array
    {
        return $this->createQueryBuilder('u')
            ->where('EXISTS (SELECT p.id FROM '.Photo::class.' p WHERE p.owner = u AND p.position IS NOT NULL)')
            ->orderBy('u.pseudo')
            ->getQuery()
            ->getResult();
    }
}
