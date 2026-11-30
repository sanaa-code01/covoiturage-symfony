<?php

namespace App\Command;

use App\Repository\TripRepository;
use App\Service\TripService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * À lancer régulièrement (cron) : passe les trajets arrivés en « effectué »,
 * ce qui ouvre la possibilité de laisser un avis.
 */
#[AsCommand(name: 'app:trips:complete', description: 'Marque comme effectués les trajets arrivés')]
final class CompleteTripsCommand extends Command
{
    public function __construct(
        private readonly TripRepository $trips,
        private readonly TripService $tripService,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $now = new \DateTimeImmutable();

        $count = 0;
        foreach ($this->trips->findArrivedButNotCompleted($now) as $trip) {
            $this->tripService->complete($trip, $now);
            ++$count;
        }

        $io->success(sprintf('%d trajet(s) marqué(s) comme effectué(s).', $count));

        return Command::SUCCESS;
    }
}
