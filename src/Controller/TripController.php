<?php

namespace App\Controller;

use App\Entity\Trip;
use App\Entity\User;
use App\Exception\BusinessRuleException;
use App\Repository\BookingRepository;
use App\Repository\ReviewRepository;
use App\Repository\TripStopRepository;
use App\Service\BookingService;
use App\Service\SeatMap;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

final class TripController extends AbstractController
{
    #[Route('/trajet/{id}', name: 'app_trip_show', requirements: ['id' => '\d+'])]
    public function show(Trip $trip, BookingRepository $bookings, ReviewRepository $reviews, Request $request): Response
    {
        // Places libres sur chaque tronçon (décision D1)
        $occupied = SeatMap::occupiedPerSegment($bookings->findActiveForTrip($trip), $trip->getSegmentCount());
        $segments = [];
        $stops = $trip->getStops()->getValues();
        for ($i = 0; $i < $trip->getSegmentCount(); ++$i) {
            $segments[] = [
                'from' => $stops[$i],
                'to' => $stops[$i + 1],
                'free' => $trip->getSeatsOffered() - $occupied[$i],
                'price' => $stops[$i]->getPriceToNextCents(),
            ];
        }

        return $this->render('trip/show.html.twig', [
            'trip' => $trip,
            'segments' => $segments,
            'driverRating' => $reviews->ratingSummary($trip->getDriver()),
            // Pré-sélection de la portion venant de la recherche
            'selectedFrom' => $request->query->getInt('from'),
            'selectedTo' => $request->query->getInt('to'),
        ]);
    }

    #[Route('/trajet/{id}/reserver', name: 'app_trip_book', methods: ['POST'])]
    #[IsGranted('ROLE_USER')]
    public function book(Trip $trip, Request $request, TripStopRepository $stops, BookingService $bookingService): Response
    {
        if (!$this->isCsrfTokenValid('book'.$trip->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        /** @var User $user */
        $user = $this->getUser();
        $from = $stops->find($request->request->getInt('from'));
        $to = $stops->find($request->request->getInt('to'));

        try {
            if (null === $from || null === $to) {
                throw new BusinessRuleException('Choisissez une étape de départ et d\'arrivée.');
            }
            $booking = $bookingService->book($trip, $user, $from, $to, $request->request->getInt('seats'));
            $this->addFlash('success', sprintf(
                'Réservation confirmée : %s → %s, %d place(s). Paiement simulé accepté.',
                $from->getCity()->getName(),
                $to->getCity()->getName(),
                $booking->getSeats(),
            ));

            return $this->redirectToRoute('app_my_bookings');
        } catch (BusinessRuleException $e) {
            $this->addFlash('danger', $e->getMessage());

            return $this->redirectToRoute('app_trip_show', ['id' => $trip->getId()]);
        }
    }
}
