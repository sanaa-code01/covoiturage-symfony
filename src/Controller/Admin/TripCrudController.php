<?php

namespace App\Controller\Admin;

use App\Entity\Trip;
use App\Enum\TripStatus;
use EasyCorp\Bundle\EasyAdminBundle\Config\Crud;
use EasyCorp\Bundle\EasyAdminBundle\Controller\AbstractCrudController;
use EasyCorp\Bundle\EasyAdminBundle\Field\AssociationField;
use EasyCorp\Bundle\EasyAdminBundle\Field\ChoiceField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IdField;
use EasyCorp\Bundle\EasyAdminBundle\Field\IntegerField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextareaField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;

class TripCrudController extends AbstractCrudController
{
    public static function getEntityFqcn(): string
    {
        return Trip::class;
    }

    public function configureCrud(Crud $crud): Crud
    {
        return $crud
            ->setEntityLabelInSingular('Trajet')
            ->setEntityLabelInPlural('Trajets')
            ->setDefaultSort(['id' => 'DESC'])
            // dates à la française : 02/12/2026 14:30
            ->setDateTimeFormat('dd/MM/yyyy HH:mm')
            ->setTimezone('Africa/Casablanca');
    }

    public function configureFields(string $pageName): iterable
    {
        yield IdField::new('id')->hideOnForm();
        // Le statut est un enum PHP : EasyAdmin ne sait pas l'afficher seul, on lui donne les libellés
        yield ChoiceField::new('status', 'Statut')
            ->setChoices(array_combine(
                array_map(fn (TripStatus $s) => $s->label(), TripStatus::cases()),
                TripStatus::cases(),
            ))
            ->renderAsBadges();
        yield TextField::new('route', 'Trajet')->setSortable(false)->hideOnForm();
        yield DateTimeField::new('departureAt', 'Départ')->setSortable(false)->hideOnForm();
        yield AssociationField::new('driver', 'Conducteur');
        yield AssociationField::new('vehicle', 'Véhicule')->hideOnIndex();
        yield IntegerField::new('seatsOffered', 'Places');
        yield TextareaField::new('comment', 'Commentaire')->hideOnIndex();
        yield DateTimeField::new('createdAt', 'Publié le')->hideOnForm()->hideOnIndex();
        yield DateTimeField::new('cancelledAt', 'Annulé le')->hideOnForm()->hideOnIndex();
    }
}
