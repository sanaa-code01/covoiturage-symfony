<?php

namespace App\Controller\Admin;

use App\Entity\Booking;
use App\Entity\User;
use EasyCorp\Bundle\EasyAdminBundle\Attribute\AdminDashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\Asset;
use EasyCorp\Bundle\EasyAdminBundle\Config\Assets;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Config\Dashboard;
use EasyCorp\Bundle\EasyAdminBundle\Config\MenuItem;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractDashboardController;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Response;

#[AdminDashboard(routePath: '/admin', routeName: 'admin')]
class DashboardController extends AbstractDashboardController
{
    /** Statuts de réservation qui occupent des places. */
    private const ACTIVE = ['confirmed', 'completed'];

    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    public function index(): Response
    {
        // Trajets par statut
        $trips = ['published' => 0, 'completed' => 0, 'cancelled' => 0];
        $rows = $this->em->createQuery('SELECT t.status AS status, COUNT(t.id) AS total FROM App\Entity\Trip t GROUP BY t.status')
            ->getResult();
        foreach ($rows as $row) {
            $status = $row['status'] instanceof \BackedEnum ? $row['status']->value : $row['status'];
            $trips[$status] = (int) $row['total'];
        }

        // Réservations actives et volume réservé
        $bookings = $this->em->createQuery(
            'SELECT COUNT(b.id) AS total, SUM(b.totalPriceCents) AS revenue FROM App\Entity\Booking b WHERE b.status IN (:active)'
        )->setParameter('active', self::ACTIVE)->getSingleResult();

        $rating = $this->em->createQuery('SELECT AVG(r.rating) FROM App\Entity\Review r')->getSingleScalarResult();

        // Portions les plus réservées
        $topRoutes = $this->em->createQuery(
            'SELECT fc.name AS fromCity, tc.name AS toCity, COUNT(b.id) AS total
             FROM App\Entity\Booking b
             JOIN b.fromStop f JOIN f.city fc
             JOIN b.toStop ts JOIN ts.city tc
             WHERE b.status IN (:active)
             GROUP BY fc.name, tc.name
             ORDER BY total DESC'
        )->setParameter('active', self::ACTIVE)->setMaxResults(5)->getResult();

        return $this->render('admin/dashboard.html.twig', [
            'stats' => [
                'users' => $this->em->getRepository(User::class)->count([]),
                'trips' => $trips,
                'bookings' => (int) $bookings['total'],
                'revenue' => (int) $bookings['revenue'],
                'rating' => null !== $rating ? round((float) $rating, 1) : null,
            ],
            'topRoutes' => $topRoutes,
            'latestBookings' => $this->em->getRepository(Booking::class)->findBy([], ['createdAt' => 'DESC'], 6),
        ]);
    }

    public function configureDashboard(): Dashboard
    {
        return Dashboard::new()
            ->setTitle('Covoiturage <span class="brand-accent">Maroc</span><small>Administration</small>')
            // Un seul thème clair, celui du site : on retire le mode sombre d'EasyAdmin
            ->disableDarkMode();
    }

    /** Dates à la française dans toutes les listes : 02/12/2026 14:30, à l'heure du Maroc. */
    public function configureCrud(): Crud
    {
        return Crud::new()
            ->setDateFormat('dd/MM/yyyy')
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setTimezone('Africa/Casablanca');
    }

    /** Les polices et les couleurs du site (thème Furrow, accent bleu océan). */
    public function configureAssets(): Assets
    {
        return Assets::new()
            ->addCssFile('https://fonts.googleapis.com/css2?family=Red+Hat+Display:wght@600&family=Red+Hat+Text:wght@400;500;600&family=Red+Hat+Mono:wght@400;500&display=swap')
            ->addCssFile('css/admin.css?v=3')
            // Le fond en courbes de niveau, dessiné par le même script que les bandeaux du site
            ->addJsFile(Asset::new('js/admin-bg.js')->defer())
            ->addJsFile(Asset::new('js/survey-map.js?v=4')->defer());
    }

    public function configureMenuItems(): iterable
    {
        yield MenuItem::linkToDashboard('Tableau de bord', 'fa fa-home');

        yield MenuItem::section('Trajets');
        yield MenuItem::linkTo(TripCrudController::class, 'Trajets', 'fas fa-route');
        yield MenuItem::linkTo(TripStopCrudController::class, 'Étapes', 'fas fa-map-marker-alt');
        yield MenuItem::linkTo(BookingCrudController::class, 'Réservations', 'fas fa-ticket-alt');
        yield MenuItem::linkTo(ReviewCrudController::class, 'Avis', 'fas fa-star');

        yield MenuItem::section('Référentiel');
        yield MenuItem::linkTo(UserCrudController::class, 'Utilisateurs', 'fas fa-users');
        yield MenuItem::linkTo(VehicleCrudController::class, 'Véhicules', 'fas fa-car');
        yield MenuItem::linkTo(CityCrudController::class, 'Villes', 'fas fa-city');

        yield MenuItem::section();
        yield MenuItem::linkToUrl('Retour au site', 'fas fa-arrow-left', '/');
    }
}
