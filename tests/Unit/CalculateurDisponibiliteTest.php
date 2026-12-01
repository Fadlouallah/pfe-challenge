<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Entity\LigneRecette;
use App\Entity\Plat;
use App\Enum\Unite;
use App\Service\CalculateurDisponibilite;
use App\Service\ConvertisseurUnite;
use App\Service\ExpanseurRecette;
use PHPUnit\Framework\TestCase;

class CalculateurDisponibiliteTest extends TestCase
{
    private CalculateurDisponibilite $disponibilite;

    protected function setUp(): void
    {
        $this->disponibilite = new CalculateurDisponibilite(new ExpanseurRecette(new ConvertisseurUnite()));
    }

    public function testPortionsPossiblesPrendLeMinimum(): void
    {
        $farine = (new Ingredient())->setNom('Farine')->setUniteBase(Unite::G)->setStockCourant('1000');
        $huile = (new Ingredient())->setNom('Huile')->setUniteBase(Unite::ML)->setStockCourant('90');

        $plat = (new Plat())->setNom('Test');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('200')->setUnite(Unite::G));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($huile)->setQuantite('50')->setUnite(Unite::ML));

        // Farine : 1000/200 = 5 ; Huile : 90/50 = 1 → minimum 1
        self::assertSame(1, $this->disponibilite->portionsPossibles($plat));
        self::assertTrue($this->disponibilite->estDisponible($plat));
    }

    public function testIndisponibleQuandUnIngredientManque(): void
    {
        $farine = (new Ingredient())->setNom('Farine')->setUniteBase(Unite::G)->setStockCourant('1000');
        $huile = (new Ingredient())->setNom('Huile')->setUniteBase(Unite::ML)->setStockCourant('30');

        $plat = (new Plat())->setNom('Test');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('200')->setUnite(Unite::G));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($huile)->setQuantite('50')->setUnite(Unite::ML));

        // Huile : 30/50 = 0 → indisponible
        self::assertSame(0, $this->disponibilite->portionsPossibles($plat));
        self::assertFalse($this->disponibilite->estDisponible($plat));

        $this->disponibilite->rafraichir($plat);
        self::assertFalse($plat->isDisponible());
    }
}
