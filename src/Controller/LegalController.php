<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class LegalController extends AbstractController
{
    #[Route('/legal', name: 'app_legal', methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('legal/index.html.twig');
    }
}
