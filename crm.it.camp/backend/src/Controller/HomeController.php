<?php

namespace App\Controller;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController
{
    public function __construct(
        #[Autowire('%kernel.project_dir%')]
        private readonly string $projectDir,
    ) {
    }

    #[Route('/', name: 'home', methods: ['GET'])]
    public function __invoke(Request $request): Response
    {
        $projectDir = realpath($this->projectDir).\DIRECTORY_SEPARATOR;
        $version = $docVersion = Kernel::MAJOR_VERSION.'.'.Kernel::MINOR_VERSION;

        ob_start();
        include $this->projectDir.'/vendor/symfony/http-kernel/Resources/welcome.html.php';
        $response = new Response((string) ob_get_clean());

        if ('web' === $request->query->get('ui')) {
            $response->headers->clearCookie('ui', '/');
        }

        return $response;
    }
}
