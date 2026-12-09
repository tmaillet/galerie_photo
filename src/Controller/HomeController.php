<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use App\Repository\PhotoRepository;
use App\Repository\UserRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Authentication\AuthenticationUtils;

class HomeController extends AbstractController
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly PhotoRepository $photos,
        private readonly AuthenticationUtils $authenticationUtils,
    ) {
    }

    #[Route('/', name: 'app_home', methods: ['GET'])]
    public function index(): Response
    {
        $owners = $this->users->findWithPublishedPhotos();

        return $this->renderGallery($owners, $owners ? $owners[array_rand($owners)] : null);
    }

    #[Route('/galerie/{pseudo:owner}', name: 'app_gallery', methods: ['GET'])]
    public function show(User $owner): Response
    {
        return $this->renderGallery($this->users->findWithPublishedPhotos(), $owner);
    }

    /** @param list<User> $owners */
    private function renderGallery(array $owners, ?User $selected): Response
    {
        return $this->render('home/index.html.twig', [
            'owners' => array_filter($owners, fn (User $owner) => $owner !== $selected),
            'selected' => $selected,
            'photos' => $selected ? $this->photos->findPublished($selected) : [],
            'last_username' => $this->authenticationUtils->getLastUsername(),
            'error' => $this->authenticationUtils->getLastAuthenticationError(),
            'registration_form' => $this->createForm(RegistrationType::class, new User())->createView(),
        ]);
    }
}
