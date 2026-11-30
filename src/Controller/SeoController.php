<?php

namespace App\Controller;

use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * SEO : plan du site pour les moteurs de recherche (page d'accueil + trajets à venir).
 * Il est déclaré dans public/robots.txt.
 */
final class SeoController extends AbstractController
{
    #[Route('/sitemap.xml', name: 'app_sitemap', defaults: ['_format' => 'xml'])]
    public function sitemap(TripRepository $trips): Response
    {
        $response = $this->render('seo/sitemap.xml.twig', [
            'trips' => $trips->findUpcoming(500),
        ]);
        $response->headers->set('Content-Type', 'application/xml; charset=UTF-8');

        return $response;
    }
}
