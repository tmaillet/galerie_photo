<?php

namespace App\Security;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\Badge\UserBadge;
use Symfony\Component\Security\Http\Event\LoginFailureEvent;
use Symfony\Component\Security\Http\Event\LoginSuccessEvent;

class LoginAttemptsListener
{
    public function __construct(
        private readonly UserRepository $users,
        private readonly EntityManagerInterface $em,
    ) {
    }

    #[AsEventListener]
    public function onLoginFailure(LoginFailureEvent $event): void
    {
        $passport = $event->getPassport();
        if (!$event->getException() instanceof BadCredentialsException || !$passport?->hasBadge(UserBadge::class)) {
            return;
        }

        $user = $this->users->findOneBy(['email' => $passport->getBadge(UserBadge::class)->getUserIdentifier()]);
        if (!$user || $user->isBlocked()) {
            return;
        }

        $user->registerFailedLogin();
        $this->em->flush();

        $remaining = User::MAX_FAILED_ATTEMPTS - $user->getFailedAttempts();
        $message = $user->isBlocked()
            ? 'Compte bloqué après 3 échecs de connexion. Contactez l\'administrateur.'
            : \sprintf('Identifiants invalides. Il vous reste %d tentative%s avant le blocage du compte.', $remaining, $remaining > 1 ? 's' : '');

        $event->getRequest()->getSession()->getFlashBag()->add('login', $message);
    }

    #[AsEventListener]
    public function onLoginSuccess(LoginSuccessEvent $event): void
    {
        $user = $event->getUser();
        if ($user instanceof User && $user->getFailedAttempts() > 0) {
            $user->resetFailedLogins();
            $this->em->flush();
        }
    }
}
