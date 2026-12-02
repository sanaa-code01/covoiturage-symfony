<?php

namespace App\Entity;

use App\Enum\TripStatus;
use App\Repository\TripRepository;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Un trajet = une liste ordonnée d'étapes (TripStop).
 * Le tronçon n relie l'étape de position n à l'étape de position n+1.
 */
#[ORM\Entity(repositoryClass: TripRepository::class)]
#[ORM\Index(columns: ['status'])]
class Trip
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?User $driver = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    private ?Vehicle $vehicle = null;

    /** Places proposées pour ce trajet (≤ places du véhicule). */
    #[ORM\Column(type: Types::SMALLINT)]
    #[Assert\Positive]
    private int $seatsOffered = 3;

    #[ORM\Column(length: 20, enumType: TripStatus::class)]
    private TripStatus $status = TripStatus::PUBLISHED;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    private ?string $comment = null;

    #[ORM\Column]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $cancelledAt = null;

    /** @var Collection<int, TripStop> */
    #[ORM\OneToMany(targetEntity: TripStop::class, mappedBy: 'trip', cascade: ['persist'], orphanRemoval: true)]
    #[ORM\OrderBy(['position' => 'ASC'])]
    private Collection $stops;

    /** @var Collection<int, Booking> */
    #[ORM\OneToMany(targetEntity: Booking::class, mappedBy: 'trip')]
    private Collection $bookings;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
        $this->stops = new ArrayCollection();
        $this->bookings = new ArrayCollection();
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getDriver(): ?User
    {
        return $this->driver;
    }

    public function setDriver(?User $driver): static
    {
        $this->driver = $driver;

        return $this;
    }

    public function getVehicle(): ?Vehicle
    {
        return $this->vehicle;
    }

    public function setVehicle(?Vehicle $vehicle): static
    {
        $this->vehicle = $vehicle;

        return $this;
    }

    public function getSeatsOffered(): int
    {
        return $this->seatsOffered;
    }

    public function setSeatsOffered(int $seatsOffered): static
    {
        $this->seatsOffered = $seatsOffered;

        return $this;
    }

    #[Assert\IsTrue(message: 'Le nombre de places proposées dépasse la capacité du véhicule.')]
    public function isSeatsOfferedWithinVehicleCapacity(): bool
    {
        return null === $this->vehicle || $this->seatsOffered <= $this->vehicle->getSeats();
    }

    public function getStatus(): TripStatus
    {
        return $this->status;
    }

    public function setStatus(TripStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getComment(): ?string
    {
        return $this->comment;
    }

    public function setComment(?string $comment): static
    {
        $this->comment = $comment;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCancelledAt(): ?\DateTimeImmutable
    {
        return $this->cancelledAt;
    }

    public function setCancelledAt(?\DateTimeImmutable $cancelledAt): static
    {
        $this->cancelledAt = $cancelledAt;

        return $this;
    }

    /** @return Collection<int, TripStop> */
    public function getStops(): Collection
    {
        return $this->stops;
    }

    /** Ajoute une étape à la fin du trajet (la position est calculée). */
    public function addStop(TripStop $stop): static
    {
        if (!$this->stops->contains($stop)) {
            $stop->setPosition($this->stops->count());
            $stop->setTrip($this);
            $this->stops->add($stop);
        }

        return $this;
    }

    public function getFirstStop(): ?TripStop
    {
        return $this->stops->first() ?: null;
    }

    public function getLastStop(): ?TripStop
    {
        return $this->stops->last() ?: null;
    }

    public function getDepartureAt(): ?\DateTimeImmutable
    {
        return $this->getFirstStop()?->getDepartureAt();
    }

    /** Nombre de tronçons = nombre d'étapes - 1. */
    public function getSegmentCount(): int
    {
        return max(0, $this->stops->count() - 1);
    }

    /** @return Collection<int, Booking> */
    public function getBookings(): Collection
    {
        return $this->bookings;
    }

    /** « Agadir → Casablanca » : utilisé par le back-office. */
    public function getRoute(): string
    {
        return (string) $this;
    }

    public function __toString(): string
    {
        return sprintf(
            '%s → %s',
            $this->getFirstStop()?->getCity()?->getName() ?? '?',
            $this->getLastStop()?->getCity()?->getName() ?? '?',
        );
    }
}
