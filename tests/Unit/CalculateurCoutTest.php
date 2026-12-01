<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Entity\LigneRecette;
use App\Entity\Plat;
use App\Enum\Unite;
use App\Service\CalculateurCout;
use App\Service\ConvertisseurUnite;
use App\Service\ExpanseurRecette;
use PHPUnit\Framework\TestCase;

class CalculateurCoutTest extends TestCase
{
    private CalculateurCout $calculateur;

    protected function setUp(): void
    {
        $this->calculateur = new CalculateurCout(new ExpanseurRecette(new ConvertisseurUnite()));
    }

    public function testCoutMatiere(): void
    {
        // Farine à 0,0010 €/g, huile à 0,0080 €/ml.
        $farine = (new Ingredient())->setNom('Farine')->setUniteBase(Unite::G)->setCoutUnitaire('0.0010');
        $huile = (new Ingredient())->setNom('Huile')->setUniteBase(Unite::ML)->setCoutUnitaire('0.0080');

        $plat = (new Plat())->setNom('Test')->setPrixVente('5.00');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('200')->setUnite(Unite::G));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($huile)->setQuantite('50')->setUnite(Unite::ML));

        // 200 × 0,0010 + 50 × 0,0080 = 0,20 + 0,40 = 0,60
        self::assertSame('0.6000', $this->calculateur->coutMatiere($plat));
        // Marge = 5,00 − 0,60 = 4,40
        self::assertSame('4.4000', $this->calculateur->marge($plat));
    }

    public function testCoutAvecConversion(): void
    {
        // 0,5 kg de farine à 0,0010 €/g = 500 g × 0,0010 = 0,50 €
        $farine = (new Ingredient())->setNom('Farine')->setUniteBase(Unite::G)->setCoutUnitaire('0.0010');
        $plat = (new Plat())->setNom('Test');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('0.5')->setUnite(Unite::KG));

        self::assertSame('0.5000', $this->calculateur->coutMatiere($plat));
    }
}
