<?php

namespace App\Controller;

use Symfony\Component\Routing\Attribute\Route;

class SecurityController
{
    #[Route('/connexion', name: 'app_login', methods: ['POST'])]
    public function login(): never
    {
        throw new \LogicException('Route interceptée par le pare-feu.');
    }

    #[Route('/deconnexion', name: 'app_logout', methods: ['POST'])]
    public function logout(): never
    {
        throw new \LogicException('Route interceptée par le pare-feu.');
    }
}
