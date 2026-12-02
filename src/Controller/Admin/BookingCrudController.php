<?php

namespace App\Controller\Admin;

use App\Entity\Booking;
use App\Enum\BookingStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;

class BookingCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Booking::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Réservation')
            ->setEntityLabelInPlural('Réservations')
            ->setDefaultSort(['id' => 'DESC'])
            // dates à la française : 02/12/2026 14:30
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setTimezone('Africa/Casablanca');
    }

    public function configureFields(string $pageName): iterable
    {
        $dirhams = fn (?int $cents) => null === $cents ? '—' : number_format($cents / 100, 2, ',', ' ').' DH';

        yield IdField::new('id')->hideOnForm();
        // Le statut est un enum PHP : EasyAdmin ne sait pas l'afficher seul, on lui donne les libellés
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(array_combine(
                array_map(fn (BookingStatus $s) => $s->label(), BookingStatus::cases()),
                BookingStatus::cases(),
            ))
            ->renderAsBadges();
        yield AssociationField::new('passenger', 'Passager');
        yield AssociationField::new('trip', 'Trajet');
        yield AssociationField::new('fromStop', 'Montée')->hideOnIndex();
        yield AssociationField::new('toStop', 'Descente')->hideOnIndex();
        yield IntegerField::new('seats', 'Places');
        yield IntegerField::new('totalPriceCents', 'Total')->formatValue($dirhams);
        yield IntegerField::new('refundCents', 'Remboursé')->formatValue($dirhams)->hideOnIndex();
        yield DateTimeField::new('createdAt', 'Réservé le')->hideOnForm();
        yield DateTimeField::new('cancelledAt', 'Annulé le')->hideOnForm()->hideOnIndex();
    }
}
