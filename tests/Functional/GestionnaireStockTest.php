<?php

namespace App\Tests\Functional;

use App\Domain\Exception\StockInsuffisantException;
use App\Entity\Ingredient;
use App\Entity\LigneRecette;
use App\Entity\MouvementStock;
use App\Entity\Perte;
use App\Entity\Plat;
use App\Enum\MotifPerte;
use App\Enum\TypeMouvement;
use App\Enum\Unite;
use App\Service\GestionnaireStock;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class GestionnaireStockTest extends KernelTestCase
{
    private EntityManagerInterface $em;
    private GestionnaireStock $gestionnaire;

    protected function setUp(): void
    {
        self::bootKernel();
        $container = static::getContainer();
        $this->em = $container->get(EntityManagerInterface::class);
        $this->gestionnaire = $container->get(GestionnaireStock::class);
    }

    public function testServirPlatDecrementeEtTraceLeMouvement(): void
    {
        $farine = $this->creerIngredient('Serv-Farine', '1000');
        $plat = $this->creerPlat('Serv-Plat', $farine, '200');

        $this->gestionnaire->servirPlat($plat, 2);

        $this->em->refresh($farine);
        self::assertSame('600.000', $farine->getStockCourant());

        $mouvements = $this->em->getRepository(MouvementStock::class)
            ->findBy(['ingredient' => $farine, 'type' => TypeMouvement::SORTIE_VENTE]);
        self::assertCount(1, $mouvements);
        self::assertSame('-400.000', $mouvements[0]->getQuantite());
        self::assertSame('600.000', $mouvements[0]->getStockApres());
    }

    public function testServirPlatRefuseEtAnnuleSiStockInsuffisant(): void
    {
        $farine = $this->creerIngredient('Insuf-Farine', '100');
        $plat = $this->creerPlat('Insuf-Plat', $farine, '200');
        $id = $farine->getId();

        try {
            $this->gestionnaire->servirPlat($plat, 1);
            self::fail('Une StockInsuffisantException était attendue.');
        } catch (StockInsuffisantException $e) {
            self::assertSame($farine, $e->ingredient);
        }

        // wrapInTransaction ferme l'EM en cas d'exception → on réinitialise pour vérifier la BDD.
        $doctrine = static::getContainer()->get('doctrine');
        $doctrine->resetManager();
        $frais = $doctrine->getManager()->getRepository(Ingredient::class)->find($id);

        self::assertSame('100.000', $frais->getStockCourant(), 'Le stock doit être inchangé (rollback).');
        self::assertSame(0, $doctrine->getManager()->getRepository(MouvementStock::class)->count(['ingredient' => $frais]));
    }

    public function testEnregistrerPerteDecremente(): void
    {
        $sucre = $this->creerIngredient('Perte-Sucre', '500');

        $perte = (new Perte())
            ->setIngredient($sucre)
            ->setQuantite('200')
            ->setUnite(Unite::G)
            ->setMotif(MotifPerte::CASSE);
        $this->gestionnaire->enregistrerPerte($perte);

        $this->em->refresh($sucre);
        self::assertSame('300.000', $sucre->getStockCourant());

        $mouvements = $this->em->getRepository(MouvementStock::class)
            ->findBy(['ingredient' => $sucre, 'type' => TypeMouvement::PERTE]);
        self::assertCount(1, $mouvements);
        self::assertSame('-200.000', $mouvements[0]->getQuantite());
    }

    private function creerIngredient(string $nom, string $stock): Ingredient
    {
        $ingredient = (new Ingredient())
            ->setNom($nom)
            ->setUniteBase(Unite::G)
            ->setStockCourant($stock)
            ->setCoutUnitaire('0.0010');
        $this->em->persist($ingredient);
        $this->em->flush();

        return $ingredient;
    }

    private function creerPlat(string $nom, Ingredient $ingredient, string $quantite): Plat
    {
        $plat = (new Plat())->setNom($nom)->setPrixVente('10.00');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($ingredient)->setQuantite($quantite)->setUnite(Unite::G));
        $this->em->persist($plat);
        $this->em->flush();

        return $plat;
    }
}
