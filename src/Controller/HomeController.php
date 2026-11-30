<?php

namespace App\Controller;

use App\Repository\CityRepository;
use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class HomeController extends AbstractController
{
    /** Recherche par départ, arrivée et date ; sans recherche, affiche les prochains trajets. */
    #[Route('/', name: 'app_home')]
    public function index(Request $request, CityRepository $cities, TripRepository $trips): Response
    {
        $fromId = $request->query->getInt('from');
        $toId = $request->query->getInt('to');
        $date = $request->query->getString('date');

        $results = null;
        if ($fromId && $toId && $date) {
            $from = $cities->find($fromId);
            $to = $cities->find($toId);
            $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $date);

            if ($from && $to && $day) {
                $results = $trips->search($from, $to, $day);
            } else {
                $this->addFlash('warning', 'Recherche invalide.');
            }
        }

        return $this->render('home/index.html.twig', [
            'cities' => $cities->findAllOrdered(),
            'results' => $results,
            'upcoming' => null === $results ? $trips->findUpcoming() : [],
            'search' => ['from' => $fromId, 'to' => $toId, 'date' => $date ?: (new \DateTimeImmutable('+1 day'))->format('Y-m-d')],
        ]);
    }
}
