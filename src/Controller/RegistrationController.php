<?php

namespace App\Controller;

use App\Entity\User;
use App\Form\RegistrationType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

class RegistrationController extends AbstractController
{
    private const CAPTCHA_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
        private readonly MailerInterface $mailer,
        #[Autowire('%app.mailer_from%')]
        private readonly string $mailerFrom,
    ) {
    }

    #[Route('/inscription', name: 'app_register', methods: ['POST'])]
    public function register(Request $request): Response
    {
        $user = new User();
        $form = $this->createForm(RegistrationType::class, $user);
        $form->handleRequest($request);

        if (!$form->isSubmitted()) {
            throw new BadRequestHttpException();
        }

        $expected = $request->getSession()->remove('captcha');
        $given = strtoupper((string) $form->get('captcha')->getData());
        if (!\is_string($expected) || !hash_equals($expected, $given)) {
            $form->get('captcha')->addError(new FormError('Le code saisi est incorrect.'));
        }

        if ($form->isValid()) {
            $password = bin2hex(random_bytes(8));
            $user->setPassword($this->hasher->hashPassword($user, $password));

            $message = (new Email())
                ->from($this->mailerFrom)
                ->to($user->getEmail())
                ->subject('Votre compte Galerie photo')
                ->text(\sprintf("Bonjour %s,\n\nVotre mot de passe : %s\n\nConnectez-vous avec votre adresse e-mail.\n", $user->getPseudo(), $password));

            try {
                $this->mailer->send($message);
                $this->em->persist($user);
                $this->em->flush();

                return $this->render('registration/_done.html.twig', ['email' => $user->getEmail()], new Response(status: 201));
            } catch (TransportExceptionInterface) {
                $form->addError(new FormError("L'e-mail n'a pas pu être envoyé, réessayez plus tard."));
            }
        }

        return $this->render('registration/_form.html.twig', ['form' => $form]);
    }

    #[Route('/captcha', name: 'app_captcha', methods: ['GET'])]
    public function captcha(Request $request): Response
    {
        $code = '';
        for ($i = 0; $i < 5; ++$i) {
            $code .= self::CAPTCHA_ALPHABET[random_int(0, \strlen(self::CAPTCHA_ALPHABET) - 1)];
        }
        $request->getSession()->set('captcha', $code);

        $small = imagecreatetruecolor(60, 20);
        imagefill($small, 0, 0, imagecolorallocate($small, 245, 245, 245));
        for ($i = 0; $i < 6; ++$i) {
            $color = imagecolorallocate($small, random_int(150, 210), random_int(150, 210), random_int(150, 210));
            imageline($small, random_int(0, 59), random_int(0, 19), random_int(0, 59), random_int(0, 19), $color);
        }
        imagestring($small, 5, 7, 2, $code, imagecolorallocate($small, 30, 30, 30));

        $image = imagecreatetruecolor(180, 60);
        imagecopyresampled($image, $small, 0, 0, 0, 0, 180, 60, 60, 20);

        ob_start();
        imagepng($image);

        return new Response(ob_get_clean(), headers: ['Content-Type' => 'image/png', 'Cache-Control' => 'no-store']);
    }
}
