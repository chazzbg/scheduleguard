<?php

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class IndexController extends AbstractController
{
    #[Route('/', name: 'app_index', priority: 1, methods: ['GET'])]
    public function index(): Response
    {
        return $this->render('base.html.twig', [
            'timezone' => date_default_timezone_get()
        ]);
    }
}
