<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class AdminController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%app.upload_dir%')]
        private readonly string $uploadDir,
    ) {
    }

    #[Route('/admin', name: 'app_admin', methods: ['GET'])]
    public function index(UserRepository $users): Response
    {
        return $this->render('admin/index.html.twig', [
            'users' => $users->findBy([], ['pseudo' => 'ASC']),
        ]);
    }

    #[Route('/admin/utilisateurs/{id}/debloquer', name: 'app_admin_unblock', methods: ['POST'])]
    public function unblock(User $user, Request $request): Response
    {
        $this->checkRequest($user, $request);

        $user->unblock();
        $this->em->flush();

        return $this->redirectToRoute('app_admin');
    }

    #[Route('/admin/utilisateurs/{id}/supprimer', name: 'app_admin_delete', methods: ['POST'])]
    public function delete(User $user, Request $request, PhotoRepository $photos): Response
    {
        $this->checkRequest($user, $request);

        $filenames = $photos->createQueryBuilder('p')
            ->select('p.filename')
            ->where('p.owner = :owner')
            ->setParameter('owner', $user)
            ->getQuery()
            ->getSingleColumnResult();
        $paths = array_map(fn (string $filename) => $this->uploadDir.'/'.$filename, $filenames);

        $this->em->remove($user);
        $this->em->flush();
        (new Filesystem())->remove($paths);

        return $this->redirectToRoute('app_admin');
    }

    private function checkRequest(User $user, Request $request): void
    {
        if (\in_array('ROLE_ADMIN', $user->getRoles(), true)
            || !$this->isCsrfTokenValid('admin_user', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException();
        }
    }
}
