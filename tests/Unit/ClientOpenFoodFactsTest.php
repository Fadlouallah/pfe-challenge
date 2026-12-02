<?php

namespace App\Tests\Unit;

use App\Enum\Allergene;
use App\Enum\StatutRechercheProduit;
use App\Service\OpenFoodFacts\ClientOpenFoodFacts;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\HttpClient\Exception\TransportException;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

/**
 * Tests du client Open Food Facts sans aucun appel réseau réel : le transport
 * HTTP est simulé par MockHttpClient.
 */
class ClientOpenFoodFactsTest extends TestCase
{
    private function client(MockHttpClient $http, ArrayAdapter $cache): ClientOpenFoodFacts
    {
        return new ClientOpenFoodFacts(
            $http,
            $cache,
            new NullLogger(),
            'https://example.test',
            'RestaurantPFE/test',
        );
    }

    public function testProduitTrouveMappeLesAllergenes(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'status' => 1,
                'product' => [
                    'product_name' => 'Yaourt nature',
                    'allergens_tags' => ['en:milk', 'fr:gluten', 'en:inconnu-xyz'],
                ],
            ])),
        ]);

        $resultat = $this->client($http, new ArrayAdapter())->chercherAllergenes('3017620422003');

        self::assertSame(StatutRechercheProduit::TROUVE, $resultat->statut);
        self::assertSame('Yaourt nature', $resultat->nomProduit);
        self::assertContains(Allergene::LAIT, $resultat->allergenes);
        self::assertContains(Allergene::GLUTEN, $resultat->allergenes);
        // Le tag inconnu est ignoré.
        self::assertCount(2, $resultat->allergenes);
    }

    public function testProduitIntrouvable404(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode(['status' => 0]), ['http_code' => 404]),
        ]);

        $resultat = $this->client($http, new ArrayAdapter())->chercherAllergenes('0000000000000');

        self::assertSame(StatutRechercheProduit::INTROUVABLE, $resultat->statut);
        self::assertSame([], $resultat->allergenes);
    }

    public function testCodeBarresInvalideNInterrogePasLApi(): void
    {
        $http = new MockHttpClient([]); // aucune réponse disponible
        $client = $this->client($http, new ArrayAdapter());

        self::assertSame(StatutRechercheProduit::INTROUVABLE, $client->chercherAllergenes('   ')->statut);
        self::assertSame(StatutRechercheProduit::INTROUVABLE, $client->chercherAllergenes('abc123')->statut);
        self::assertSame(0, $http->getRequestsCount());
    }

    public function testReponseEnErreurRenvoieStatutErreurSansException(): void
    {
        $http = new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
        ]);

        $resultat = $this->client($http, new ArrayAdapter())->chercherAllergenes('3017620422003');

        self::assertSame(StatutRechercheProduit::ERREUR, $resultat->statut);
    }

    public function testErreurReseauRenvoieStatutErreur(): void
    {
        $http = new MockHttpClient(static function (): MockResponse {
            throw new TransportException('réseau indisponible');
        });

        $resultat = $this->client($http, new ArrayAdapter())->chercherAllergenes('3017620422003');

        self::assertSame(StatutRechercheProduit::ERREUR, $resultat->statut);
    }

    public function testResultatMisEnCacheEvitLesAppelsSuivants(): void
    {
        $http = new MockHttpClient([
            new MockResponse(json_encode([
                'status' => 1,
                'product' => ['product_name' => 'Produit', 'allergens_tags' => ['en:eggs']],
            ])),
        ]);
        $client = $this->client($http, new ArrayAdapter());

        $premier = $client->chercherAllergenes('3017620422003');
        $second = $client->chercherAllergenes('3017620422003');

        self::assertSame(StatutRechercheProduit::TROUVE, $premier->statut);
        self::assertSame(StatutRechercheProduit::TROUVE, $second->statut);
        // Un seul appel réseau malgré deux recherches.
        self::assertSame(1, $http->getRequestsCount());
    }

    public function testErreurNEstPasMiseEnCache(): void
    {
        // Première réponse en erreur, puis succès : un nouvel appel doit être tenté.
        $http = new MockHttpClient([
            new MockResponse('', ['http_code' => 500]),
            new MockResponse(json_encode([
                'status' => 1,
                'product' => ['product_name' => 'Produit', 'allergens_tags' => ['en:milk']],
            ])),
        ]);
        $client = $this->client($http, new ArrayAdapter());

        self::assertSame(StatutRechercheProduit::ERREUR, $client->chercherAllergenes('3017620422003')->statut);
        self::assertSame(StatutRechercheProduit::TROUVE, $client->chercherAllergenes('3017620422003')->statut);
        self::assertSame(2, $http->getRequestsCount());
    }
}
