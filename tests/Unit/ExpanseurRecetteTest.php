<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Entity\LignePreparation;
use App\Entity\LigneRecette;
use App\Entity\Plat;
use App\Entity\Preparation;
use App\Enum\Unite;
use App\Service\ConvertisseurUnite;
use App\Service\ExpanseurRecette;
use PHPUnit\Framework\TestCase;

class ExpanseurRecetteTest extends TestCase
{
    private ExpanseurRecette $expanseur;

    protected function setUp(): void
    {
        $this->expanseur = new ExpanseurRecette(new ConvertisseurUnite());
    }

    public function testExpansionRecursiveAvecConversionEtRendement(): void
    {
        $farine = (new Ingredient())->setNom('Farine')->setUniteBase(Unite::G);
        $huile = (new Ingredient())->setNom('Huile')->setUniteBase(Unite::ML);
        $sel = (new Ingredient())->setNom('Sel')->setUniteBase(Unite::G);

        // Préparation « Pâte » : 1000 g produits à partir de 700 g de farine + 30 ml d'huile.
        $pate = (new Preparation())->setNom('Pâte')->setUniteRendement(Unite::G)->setRendement('1000');
        $pate->addLigne((new LignePreparation())->setIngredient($farine)->setQuantite('700')->setUnite(Unite::G));
        $pate->addLigne((new LignePreparation())->setIngredient($huile)->setQuantite('30')->setUnite(Unite::ML));

        // Plat : 250 g de pâte + 10 g de sel + 0,2 kg de farine (conversion kg → g).
        $plat = (new Plat())->setNom('Test');
        $plat->addLigneRecette((new LigneRecette())->setPreparation($pate)->setQuantite('250')->setUnite(Unite::G));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($sel)->setQuantite('10')->setUnite(Unite::G));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('0.2')->setUnite(Unite::KG));

        $resultat = $this->indexerParNom($this->expanseur->pourPlat($plat));

        // Farine : 700 × (250/1000) = 175 g (via pâte) + 200 g (direct) = 375 g
        self::assertEqualsWithDelta(375.0, $resultat['Farine'], 1e-9);
        // Huile : 30 × (250/1000) = 7,5 ml
        self::assertEqualsWithDelta(7.5, $resultat['Huile'], 1e-9);
        self::assertEqualsWithDelta(10.0, $resultat['Sel'], 1e-9);
    }

    public function testPortionsMultiplient(): void
    {
        $sel = (new Ingredient())->setNom('Sel')->setUniteBase(Unite::G);
        $plat = (new Plat())->setNom('Test');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($sel)->setQuantite('10')->setUnite(Unite::G));

        $resultat = $this->indexerParNom($this->expanseur->pourPlat($plat, 3.0));

        self::assertEqualsWithDelta(30.0, $resultat['Sel'], 1e-9);
    }

    /**
     * @param \App\Domain\Consommation[] $consommations
     * @return array<string, float>
     */
    private function indexerParNom(array $consommations): array
    {
        $map = [];
        foreach ($consommations as $consommation) {
            $map[$consommation->ingredient->getNom()] = $consommation->quantiteBase;
        }

        return $map;
    }
}
