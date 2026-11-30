<?php

namespace App\Service;

use App\Entity\Booking;
use App\Entity\Review;
use App\Entity\User;
use App\Enum\BookingStatus;
use App\Exception\BusinessRuleException;
use App\Repository\ReviewRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Décision D4 : seul le passager note le conducteur, une fois le trajet effectué,
 * dans les 14 jours qui suivent l'arrivée.
 */
final class ReviewService
{
    public const REVIEW_WINDOW_DAYS = 14;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly ReviewRepository $reviews,
    ) {
    }

    public function leaveReview(Booking $booking, User $author, int $rating, ?string $comment, ?\DateTimeImmutable $now = null): Review
    {
        $now ??= new \DateTimeImmutable();

        if ($booking->getPassenger() !== $author) {
            throw new BusinessRuleException('Seul le passager de cette réservation peut laisser un avis.');
        }
        if (BookingStatus::COMPLETED !== $booking->getStatus()) {
            throw new BusinessRuleException('Un avis ne peut être déposé qu\'après un trajet effectué.');
        }
        $deadline = $booking->getToStop()->getDepartureAt()->modify(sprintf('+%d days', self::REVIEW_WINDOW_DAYS));
        if ($now > $deadline) {
            throw new BusinessRuleException(sprintf('Le délai de %d jours pour laisser un avis est dépassé.', self::REVIEW_WINDOW_DAYS));
        }
        if ($rating < 1 || $rating > 5) {
            throw new BusinessRuleException('La note doit être comprise entre 1 et 5.');
        }
        if (null !== $this->reviews->findOneBy(['booking' => $booking, 'author' => $author])) {
            throw new BusinessRuleException('Vous avez déjà laissé un avis pour ce trajet.');
        }

        $review = (new Review())
            ->setBooking($booking)
            ->setAuthor($author)
            ->setTarget($booking->getTrip()->getDriver())
            ->setRating($rating)
            ->setComment($comment);

        $this->em->persist($review);
        $this->em->flush();

        return $review;
    }
}
