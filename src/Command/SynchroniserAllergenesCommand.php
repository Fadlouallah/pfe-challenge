<?php

namespace App\Command;

use App\Enum\StatutRechercheProduit;
use App\Repository\IngredientRepository;
use App\Repository\PlatRepository;
use App\Service\SynchroniseurAllergenes;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Synchronise les allergènes :
 *  1. enrichit les ingrédients ayant un code-barres depuis Open Food Facts ;
 *  2. recalcule les allergènes agrégés de chaque plat.
 *
 * L'option --sans-api saute l'étape réseau et se contente de ré-agréger les
 * plats depuis les allergènes déjà connus (utile hors ligne).
 */
#[AsCommand(
    name: 'app:allergenes:synchroniser',
    description: 'Enrichit les allergènes des ingrédients via Open Food Facts puis les agrège sur les plats.',
)]
class SynchroniserAllergenesCommand extends Command
{
    public function __construct(
        private readonly IngredientRepository $ingredients,
        private readonly PlatRepository $plats,
        private readonly SynchroniseurAllergenes $synchroniseur,
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('sans-api', null, InputOption::VALUE_NONE, 'Ne pas interroger Open Food Facts ; seulement ré-agréger les plats.');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $sansApi = (bool) $input->getOption('sans-api');

        if (!$sansApi) {
            $io->section('Enrichissement des ingrédients depuis Open Food Facts');
            $compteurs = [
                StatutRechercheProduit::TROUVE->value => 0,
                StatutRechercheProduit::INTROUVABLE->value => 0,
                StatutRechercheProduit::ERREUR->value => 0,
            ];
            $avecCode = 0;

            foreach ($this->ingredients->findAll() as $ingredient) {
                if ($ingredient->getCodeBarres() === null || trim($ingredient->getCodeBarres()) === '') {
                    continue;
                }
                ++$avecCode;
                $statut = $this->synchroniseur->enrichirIngredient($ingredient);
                ++$compteurs[$statut->value];
            }

            $io->listing([
                sprintf('%d ingrédient(s) avec code-barres interrogé(s)', $avecCode),
                sprintf('%d trouvé(s) et vérifié(s)', $compteurs[StatutRechercheProduit::TROUVE->value]),
                sprintf('%d introuvable(s) — saisie manuelle conservée', $compteurs[StatutRechercheProduit::INTROUVABLE->value]),
                sprintf('%d en erreur API — signalés « non vérifiés »', $compteurs[StatutRechercheProduit::ERREUR->value]),
            ]);
        }

        $io->section('Agrégation des allergènes sur les plats');
        $plats = $this->plats->findAll();
        foreach ($plats as $plat) {
            $this->synchroniseur->recalculerPlat($plat);
        }

        $this->em->flush();

        $io->success(sprintf('%d plat(s) mis à jour.', count($plats)));

        return Command::SUCCESS;
    }
}
