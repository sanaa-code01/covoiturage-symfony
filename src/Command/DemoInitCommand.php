<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Niveau 5 : charge les données de démonstration au premier démarrage, et seulement si la base est vide.
 * Appelée automatiquement par le conteneur PHP (docker/php/entrypoint.sh) ; un redémarrage ne les écrase donc pas.
 */
#[AsCommand(name: 'app:demo:init', description: 'Charge les données de démonstration si la base est vide')]
final class DemoInitCommand extends Command
{
    public function __construct(private readonly UserRepository $users)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        if ($this->users->count([]) > 0) {
            $io->writeln('Données déjà présentes : rien à charger.');

            return Command::SUCCESS;
        }

        $io->writeln('Base vide : chargement des données de démonstration…');
        $arguments = new ArrayInput(['--no-interaction' => true]);
        $arguments->setInteractive(false);

        return $this->getApplication()->find('doctrine:fixtures:load')->run($arguments, $output);
    }
}
