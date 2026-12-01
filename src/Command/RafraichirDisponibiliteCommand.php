<?php

namespace App\Command;

use App\Repository\PlatRepository;
use App\Service\CalculateurDisponibilite;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:stock:rafraichir-disponibilite',
    description: 'Recalcule la disponibilité de tous les plats à partir du stock courant.',
)]
class RafraichirDisponibiliteCommand extends Command
{
    public function __construct(
        private readonly PlatRepository $plats,
        private readonly CalculateurDisponibilite $disponibilite,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $disponibles = 0;
        $plats = $this->plats->findAll();

        foreach ($plats as $plat) {
            if ($this->disponibilite->rafraichir($plat)) {
                ++$disponibles;
            }
        }
        $this->em->flush();

        $io->success(sprintf('%d plats traités : %d disponibles, %d indisponibles.', count($plats), $disponibles, count($plats) - $disponibles));

        return Command::SUCCESS;
    }
}
