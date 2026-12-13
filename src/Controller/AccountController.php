<?php

namespace App\Controller;

use App\Form\PhotoUploadType;
use App\Repository\PhotoRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class AccountController extends AbstractController
{
    #[Route('/mon-espace', name: 'app_account', methods: ['GET'])]
    public function index(PhotoRepository $photos): Response
    {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('app_admin');
        }

        return $this->render('account/index.html.twig', [
            'photos' => $photos->findBy(['owner' => $this->getUser()], ['createdAt' => 'DESC']),
            'upload_form' => $this->createForm(PhotoUploadType::class)->createView(),
        ]);
    }
}
