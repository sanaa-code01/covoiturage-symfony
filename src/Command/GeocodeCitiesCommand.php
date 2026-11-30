<?php

namespace App\Command;

use App\Repository\CityRepository;
use App\Service\CityLocator;
use App\Exception\RoutingUnavailableException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Géocodage par lot des villes sans coordonnées (par ex. ajoutées depuis l'administration).
 * Respecte la limite de Nominatim : au plus une requête par seconde.
 */
#[AsCommand(name: 'app:cities:geocode', description: 'Récupère les coordonnées GPS des villes via Nominatim')]
final class GeocodeCitiesCommand extends Command
{
    public function __construct(
        private readonly CityRepository $cities,
        private readonly CityLocator $locator,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $missing = array_filter($this->cities->findAll(), fn ($city) => !$city->hasCoordinates());

        if ([] === $missing) {
            $io->success('Toutes les villes ont déjà des coordonnées.');

            return Command::SUCCESS;
        }

        foreach ($missing as $city) {
            try {
                $found = $this->locator->ensureCoordinates($city);
                $io->writeln(sprintf('%s %s', $found ? '✔' : '✘ introuvable :', $city->getName()));
            } catch (RoutingUnavailableException $e) {
                $io->error($e->getMessage());

                return Command::FAILURE;
            }
            sleep(1); // politique d'usage de Nominatim : 1 requête par seconde maximum
        }

        $io->success('Géocodage terminé.');

        return Command::SUCCESS;
    }
}
