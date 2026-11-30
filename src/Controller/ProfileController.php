<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\ReviewRepository;
use App\Repository\TripRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class ProfileController extends AbstractController
{
    /** Profil public : note moyenne, avis reçus, trajets effectués et annulations (D4, D6). */
    #[Route('/profil/{id}', name: 'app_profile', requirements: ['id' => '\d+'])]
    public function show(User $user, ReviewRepository $reviews, TripRepository $trips): Response
    {
        return $this->render('profile/show.html.twig', [
            'profile' => $user,
            'rating' => $reviews->ratingSummary($user),
            'reviews' => $reviews->findForTarget($user),
            'completedTrips' => $trips->countCompletedByDriver($user),
            'cancelledTrips' => $trips->countCancelledByDriver($user),
        ]);
    }
}
