<?php

namespace App\Tests\Unit;

use App\Entity\Ingredient;
use App\Entity\LignePreparation;
use App\Entity\LigneRecette;
use App\Entity\Plat;
use App\Entity\Preparation;
use App\Enum\Allergene;
use App\Enum\StatutRechercheProduit;
use App\Enum\Unite;
use App\Service\ConvertisseurUnite;
use App\Service\ExpanseurRecette;
use App\Service\OpenFoodFacts\ClientOpenFoodFacts;
use App\Service\SynchroniseurAllergenes;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

class SynchroniseurAllergenesTest extends TestCase
{
    private function synchroniseur(MockHttpClient $http): SynchroniseurAllergenes
    {
        $client = new ClientOpenFoodFacts($http, new ArrayAdapter(), new NullLogger(), 'https://example.test', 'test');

        return new SynchroniseurAllergenes($client, new ExpanseurRecette(new ConvertisseurUnite()));
    }

    private function ingredient(string $nom, Unite $unite, array $allergenes, bool $verifies): Ingredient
    {
        return (new Ingredient())
            ->setNom($nom)
            ->setUniteBase($unite)
            ->setAllergenes(array_map(static fn (Allergene $a) => $a->value, $allergenes))
            ->setAllergenesVerifies($verifies);
    }

    public function testAgregationRecursiveDesAllergenes(): void
    {
        $lait = $this->ingredient('Lait', Unite::ML, [Allergene::LAIT], true);
        $farine = $this->ingredient('Farine', Unite::G, [Allergene::GLUTEN], true);
        $sauceSoja = $this->ingredient('Sauce soja', Unite::ML, [Allergene::SOJA], false);

        $bechamel = (new Preparation())->setNom('Béchamel')->setUniteRendement(Unite::ML)->setRendement('1000');
        $bechamel->addLigne((new LignePreparation())->setIngredient($lait)->setQuantite('800')->setUnite(Unite::ML));
        $bechamel->addLigne((new LignePreparation())->setIngredient($farine)->setQuantite('80')->setUnite(Unite::G));

        $plat = (new Plat())->setNom('Gratin');
        $plat->addLigneRecette((new LigneRecette())->setPreparation($bechamel)->setQuantite('200')->setUnite(Unite::ML));
        $plat->addLigneRecette((new LigneRecette())->setIngredient($sauceSoja)->setQuantite('20')->setUnite(Unite::ML));

        $this->synchroniseur(new MockHttpClient([]))->recalculerPlat($plat);

        $calcules = $plat->getAllergenesCalcules();
        sort($calcules);
        self::assertSame([Allergene::GLUTEN->value, Allergene::LAIT->value, Allergene::SOJA->value], $calcules);
        // Un ingrédient non vérifié (sauce soja) rend tout le plat « non vérifié ».
        self::assertFalse($plat->isAllergenesVerifies());
    }

    public function testPlatEntierementVerifie(): void
    {
        $farine = $this->ingredient('Farine', Unite::G, [Allergene::GLUTEN], true);
        $plat = (new Plat())->setNom('Pain');
        $plat->addLigneRecette((new LigneRecette())->setIngredient($farine)->setQuantite('100')->setUnite(Unite::G));

        $this->synchroniseur(new MockHttpClient([]))->recalculerPlat($plat);

        self::assertSame([Allergene::GLUTEN->value], $plat->getAllergenesCalcules());
        self::assertTrue($plat->isAllergenesVerifies());
    }

    public function testEnrichissementDepuisOpenFoodFacts(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'status' => 1,
                'product' => ['product_name' => 'Sauce soja', 'allergens_tags' => ['en:soybeans', 'en:gluten']],
            ])),
        ]);
        $ingredient = $this->ingredient('Sauce soja', Unite::ML, [], false)->setCodeBarres('3017620422003');

        $statut = $this->synchroniseur($http)->enrichirIngredient($ingredient);

        self::assertSame(StatutRechercheProduit::TROUVE, $statut);
        self::assertTrue($ingredient->isAllergenesVerifies());
        $allergenes = $ingredient->getAllergenes();
        sort($allergenes);
        self::assertSame([Allergene::GLUTEN->value, Allergene::SOJA->value], $allergenes);
    }

    public function testSansCodeBarresConserveLaSaisieManuelle(): void
    {
        $ingredient = $this->ingredient('Épice maison', Unite::G, [Allergene::MOUTARDE], false);

        $statut = $this->synchroniseur(new MockHttpClient([]))->enrichirIngredient($ingredient);

        self::assertSame(StatutRechercheProduit::INTROUVABLE, $statut);
        // Saisie manuelle inchangée.
        self::assertSame([Allergene::MOUTARDE->value], $ingredient->getAllergenes());
        self::assertFalse($ingredient->isAllergenesVerifies());
    }
}
