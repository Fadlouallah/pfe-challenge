<?php

namespace App\Tests\Functional;

use App\Entity\Ingredient;
use App\Entity\Inventaire;
use App\Entity\LigneInventaire;
use App\Entity\MouvementStock;
use App\Enum\StatutInventaire;
use App\Enum\TypeMouvement;
use App\Enum\Unite;
use App\Service\ServiceInventaire;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ServiceInventaireTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private ServiceInventaire $service;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->service = $container->get(ServiceInventaire::class);
    }

    public function testClotureGenereUnAjustement(): void
    {
        $riz = (new Ingredient())->setNom('Inv-Riz')->setUniteBase(Unite::G)->setStockCourant('500');
        $this->em->persist($riz);
        $this->em->flush();

        $inventaire = new Inventaire();
        $this->service->demarrer($inventaire);

        $ligne = null;
        foreach ($inventaire->getLignes() as $candidate) {
            if ($candidate->getIngredient() === $riz) {
                $ligne = $candidate;
                break;
            }
        }
        self::assertInstanceOf(LigneInventaire::class, $ligne);
        self::assertEqualsWithDelta(500.0, (float) $ligne->getStockTheorique(), 1e-9);

        // Stock réellement compté : 480 (écart de −20).
        $ligne->setStockCompte('480');
        $this->em->flush();

        $this->service->cloturer($inventaire);

        $this->em->refresh($riz);
        self::assertSame('480.000', $riz->getStockCourant());
        self::assertSame(StatutInventaire::CLOTURE, $inventaire->getStatut());

        $ajustements = $this->em->getRepository(MouvementStock::class)
            ->findBy(['ingredient' => $riz, 'type' => TypeMouvement::AJUSTEMENT_INVENTAIRE]);
        self::assertCount(1, $ajustements);
        self::assertSame('-20.000', $ajustements[0]->getQuantite());
        self::assertSame('480.000', $ajustements[0]->getStockApres());
    }
}
