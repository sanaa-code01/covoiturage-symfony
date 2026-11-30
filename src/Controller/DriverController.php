<?php

namespace App\Controller;

use App\Entity\Trip;
use App\Entity\User;
use App\Entity\Vehicle;
use App\Exception\BusinessRuleException;
use App\Repository\CityRepository;
use App\Repository\TripRepository;
use App\Repository\VehicleRepository;
use App\Service\TripService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/** Espace conducteur : véhicules, publication de trajets, passagers, annulation. */
#[IsGranted('ROLE_USER')]
#[Route('/conducteur')]
final class DriverController extends AbstractController
{
    #[Route('/trajets', name: 'app_driver_trips')]
    public function trips(TripRepository $trips): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        return $this->render('driver/trips.html.twig', [
            'trips' => $trips->findByDriver($user),
            'now' => new \DateTimeImmutable(),
        ]);
    }

    #[Route('/trajets/nouveau', name: 'app_driver_trip_new')]
    public function newTrip(Request $request, CityRepository $cities, VehicleRepository $vehicles, TripService $tripService): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($user->getVehicles()->isEmpty()) {
            $this->addFlash('info', 'Ajoutez d\'abord un véhicule pour publier un trajet.');

            return $this->redirectToRoute('app_driver_vehicles');
        }

        $submitted = [];
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_trip', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $submitted = $request->request->all('stops');
            $stops = [];
            foreach ($submitted as $row) {
                if ('' === ($row['city'] ?? '')) {
                    continue; // ligne d'étape laissée vide
                }
                $price = trim((string) ($row['price'] ?? ''));
                $stops[] = [
                    'city' => $cities->find((int) $row['city']),
                    'departureAt' => \DateTimeImmutable::createFromFormat('Y-m-d\TH:i', (string) ($row['departureAt'] ?? '')) ?: null,
                    'priceCents' => '' === $price ? null : (int) round((float) str_replace(',', '.', $price) * 100),
                ];
            }

            try {
                $trip = $tripService->publish(
                    $user,
                    $vehicles->find($request->request->getInt('vehicle')),
                    $request->request->getInt('seats'),
                    $stops,
                    trim($request->request->getString('comment')),
                );
                $this->addFlash('success', 'Trajet publié !');

                return $this->redirectToRoute('app_trip_show', ['id' => $trip->getId()]);
            } catch (BusinessRuleException $e) {
                $this->addFlash('danger', $e->getMessage());
            }
        }

        return $this->render('driver/new_trip.html.twig', [
            'cities' => $cities->findAllOrdered(),
            'vehicles' => $user->getVehicles(),
            'submitted' => $submitted,
            'form' => $request->request->all(),
        ]);
    }

    #[Route('/trajets/{id}/annuler', name: 'app_driver_trip_cancel', methods: ['POST'])]
    public function cancelTrip(Trip $trip, Request $request, TripService $tripService): Response
    {
        if (!$this->isCsrfTokenValid('cancel_trip'.$trip->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }

        try {
            $tripService->cancelByDriver($trip, $this->getUser());
            $this->addFlash('success', 'Trajet annulé. Les passagers sont remboursés à 100 %.');
        } catch (BusinessRuleException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_driver_trips');
    }

    #[Route('/trajets/{id}/effectue', name: 'app_driver_trip_complete', methods: ['POST'])]
    public function completeTrip(Trip $trip, Request $request, TripService $tripService): Response
    {
        if (!$this->isCsrfTokenValid('complete_trip'.$trip->getId(), $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide.');
        }
        if ($trip->getDriver() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        try {
            $tripService->complete($trip);
            $this->addFlash('success', 'Trajet marqué comme effectué : vos passagers peuvent laisser un avis.');
        } catch (BusinessRuleException $e) {
            $this->addFlash('danger', $e->getMessage());
        }

        return $this->redirectToRoute('app_driver_trips');
    }

    #[Route('/vehicules', name: 'app_driver_vehicles')]
    public function vehicles(Request $request, EntityManagerInterface $em, ValidatorInterface $validator): Response
    {
        /** @var User $user */
        $user = $this->getUser();

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('new_vehicle', $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide.');
            }

            $vehicle = (new Vehicle())
                ->setBrand(trim($request->request->getString('brand')))
                ->setModel(trim($request->request->getString('model')))
                ->setColor(trim($request->request->getString('color')) ?: null)
                ->setPlate(trim($request->request->getString('plate')))
                ->setSeats($request->request->getInt('seats'));
            $user->addVehicle($vehicle);

            $errors = $validator->validate($vehicle);
            if (count($errors) > 0) {
                $user->getVehicles()->removeElement($vehicle);
                foreach ($errors as $error) {
                    $this->addFlash('danger', $error->getPropertyPath().' : '.$error->getMessage());
                }
            } else {
                $em->persist($vehicle);
                $em->flush();
                $this->addFlash('success', 'Véhicule ajouté.');

                return $this->redirectToRoute('app_driver_vehicles');
            }
        }

        return $this->render('driver/vehicles.html.twig', ['vehicles' => $user->getVehicles()]);
    }
}
