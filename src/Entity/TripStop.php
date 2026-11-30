<?php

namespace App\Entity;

use App\Repository\TripStopRepository;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Étape d'un trajet. Porte aussi les infos du tronçon qui part de cette étape
 * vers la suivante (prix, distance). Pour la dernière étape, ces champs sont null.
 *
 * Les prix sont stockés en centimes (entiers) pour éviter les erreurs d'arrondi des flottants.
 */
#[ORM\Entity(repositoryClass: TripStopRepository::class)]
#[ORM\UniqueConstraint(name: 'uniq_trip_position', columns: ['trip_id', 'position'])]
class TripStop
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne(inversedBy: 'stops')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private ?Trip $trip = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?City $city = null;

    /** 0 = départ, puis 1, 2… */
    #[ORM\Column(type: Types::SMALLINT)]
    private int $position = 0;

    /** Heure de passage (départ) à cette étape. */
    #[ORM\Column]
    #[Assert\NotNull]
    private ?\DateTimeImmutable $departureAt = null;

    /** Prix du tronçon vers l'étape suivante, en centimes de dirham. */
    #[ORM\Column(nullable: true)]
    #[Assert\PositiveOrZero]
    private ?int $priceToNextCents = null;

    /** Distance routière vers l'étape suivante (km), fournie par OSRM au niveau 4. */
    #[ORM\Column(nullable: true)]
    private ?float $distanceKmToNext = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTrip(): ?Trip
    {
        return $this->trip;
    }

    public function setTrip(?Trip $trip): static
    {
        $this->trip = $trip;

        return $this;
    }

    public function getCity(): ?City
    {
        return $this->city;
    }

    public function setCity(?City $city): static
    {
        $this->city = $city;

        return $this;
    }

    public function getPosition(): int
    {
        return $this->position;
    }

    public function setPosition(int $position): static
    {
        $this->position = $position;

        return $this;
    }

    public function getDepartureAt(): ?\DateTimeImmutable
    {
        return $this->departureAt;
    }

    public function setDepartureAt(\DateTimeImmutable $departureAt): static
    {
        $this->departureAt = $departureAt;

        return $this;
    }

    public function getPriceToNextCents(): ?int
    {
        return $this->priceToNextCents;
    }

    public function setPriceToNextCents(?int $priceToNextCents): static
    {
        $this->priceToNextCents = $priceToNextCents;

        return $this;
    }

    public function getDistanceKmToNext(): ?float
    {
        return $this->distanceKmToNext;
    }

    public function setDistanceKmToNext(?float $distanceKmToNext): static
    {
        $this->distanceKmToNext = $distanceKmToNext;

        return $this;
    }

    public function __toString(): string
    {
        return sprintf('%s (%s)', $this->city?->getName(), $this->departureAt?->format('d/m H:i'));
    }
}
