<?php

namespace App\Controller;

use App\Entity\Photo;
use App\Form\PhotoUploadType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class PhotoController extends AbstractController
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        #[Autowire('%app.upload_dir%')]
        private readonly string $uploadDir,
    ) {
    }

    #[Route('/mon-espace/photos', name: 'app_photo_upload', methods: ['POST'])]
    public function upload(Request $request): Response
    {
        $form = $this->createForm(PhotoUploadType::class);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            $form->addError(new FormError('Aucun fichier reçu ou fichier trop volumineux (5 Mo maximum).'));
        } elseif ($form->isValid()) {
            $file = $form->get('file')->getData();
            $size = $file->getSize();
            $filename = bin2hex(random_bytes(16)).'.'.$file->guessExtension();
            $file->move($this->uploadDir, $filename);

            $this->em->persist(new Photo($this->getUser(), $filename, $size));
            $this->em->flush();

            return new Response(status: 201);
        }

        return $this->render('account/_upload.html.twig', ['form' => $form], new Response(status: 422));
    }
}
