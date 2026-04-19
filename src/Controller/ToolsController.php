<?php

declare(strict_types=1);

namespace App\Controller;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/tools', name: 'tools_')]
class ToolsController extends AbstractController
{
    #[Route('/sprite-splitter', name: 'sprite_splitter')]
    public function spriteSplitter(): Response
    {
        return $this->render('tools/sprite_splitter.html.twig');
    }
}
