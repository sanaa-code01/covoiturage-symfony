<?php

namespace App\Controller;

use App\Entity\Booking;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Exception\BusinessRuleException;
use App\Repository\BookingRepository;
use App\Repository\ReviewRepository;
use App\Service\BookingService;
use App\Service\RefundPolicy;
use App\Service\ReviewService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

/** Espace passager : réservations, annulations, avis. */
#[IsGranted('ROLE_USER')]
final class BookingController extends AbstractController
{
    #[Route('/mes-reservations', name: 'app_my_bookings')]
    public function index(BookingRepository $bookings, ReviewRepository $reviews): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $now = new \DateTimeImmutable();
        $all = $bookings->findForPassenger($user);

        // Remboursement prévu si le passager annule maintenant (décision D5)
        $refunds = [];
        foreach ($all as $booking) {
            if (BookingStatus::CONFIRMED === $booking->getStatus() && RefundPolicy::canPassengerCancel($booking, $now)) {
                $refunds[$booking->getId()] = RefundPolicy::passengerRefundCents($booking, $now);
            }
        }

        return $this->render('booking/index.html.twig', [
            'bookings' => $all,
            'refunds' => $refunds,
            'reviewed' => $reviews->reviewedBookingIds($user),
        ]);
    }

    #[Route('/reservation/{id}/annuler', name: 'app_booking_cancel', methods: ['POST'])]
    public function cancel(Booking $booking, Request $request, BookingService $bookingService): Response
    {
        if (!$this->isCsrfTokenValid('cancel'.$booking->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $bookingService->cancelByPassenger($booking, $this->getUser());
            $this->addFlash('success', sprintf('Réservation annulée. Remboursement : %s DH.', number_format($booking->getRefundCents() / 100, 2, ',', ' ')));
        } catch (BusinessRuleException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_my_bookings');
    }

    #[Route('/reservation/{id}/avis', name: 'app_booking_review', methods: ['POST'])]
    public function review(Booking $booking, Request $request, ReviewService $reviewService): Response
    {
        if (!$this->isCsrfTokenValid('review'.$booking->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $reviewService->leaveReview(
                $booking,
                $this->getUser(),
                $request->request->getInt('rating'),
                trim($request->request->getString('comment')) ?: null,
            );
            $this->addFlash('success', 'Merci pour votre avis !');
        } catch (BusinessRuleException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_my_bookings');
    }
}
