<?php

namespace App\Service\OpenFoodFacts;

use App\Enum\Allergene;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Interroge l'API publique Open Food Facts pour récupérer les allergènes d'un
 * produit à partir de son code-barres (EAN).
 *
 * - En-tête User-Agent identifiant (bonne pratique exigée par Open Food Facts).
 * - Mise en cache des réponses (produit trouvé ou introuvable) pour éviter de
 *   réinterroger l'API à chaque calcul ; les erreurs réseau ne sont pas mises
 *   en cache afin de pouvoir réessayer plus tard.
 * - Les tags d'allergènes d'Open Food Facts sont traduits vers l'enum interne
 *   {@see Allergene} ; les tags inconnus sont ignorés.
 */
class ClientOpenFoodFacts
{
    /**
     * Correspondance tag Open Food Facts (sans préfixe de langue) → allergène interne.
     * Open Food Facts renvoie des tags du type « en:milk », « fr:lait ».
     */
    private const CORRESPONDANCE = [
        'gluten' => Allergene::GLUTEN,
        'crustaceans' => Allergene::CRUSTACES,
        'crustaces' => Allergene::CRUSTACES,
        'eggs' => Allergene::OEUFS,
        'oeufs' => Allergene::OEUFS,
        'fish' => Allergene::POISSON,
        'poisson' => Allergene::POISSON,
        'peanuts' => Allergene::ARACHIDES,
        'arachides' => Allergene::ARACHIDES,
        'soybeans' => Allergene::SOJA,
        'soja' => Allergene::SOJA,
        'milk' => Allergene::LAIT,
        'lait' => Allergene::LAIT,
        'nuts' => Allergene::FRUITS_A_COQUE,
        'tree-nuts' => Allergene::FRUITS_A_COQUE,
        'fruits-a-coque' => Allergene::FRUITS_A_COQUE,
        'celery' => Allergene::CELERI,
        'celeri' => Allergene::CELERI,
        'mustard' => Allergene::MOUTARDE,
        'moutarde' => Allergene::MOUTARDE,
        'sesame-seeds' => Allergene::SESAME,
        'sesame' => Allergene::SESAME,
        'sulphur-dioxide-and-sulphites' => Allergene::SULFITES,
        'sulphites' => Allergene::SULFITES,
        'sulfites' => Allergene::SULFITES,
        'lupin' => Allergene::LUPIN,
        'molluscs' => Allergene::MOLLUSQUES,
        'mollusques' => Allergene::MOLLUSQUES,
    ];

    public function __construct(
        private readonly HttpClientInterface $client,
        #[Autowire(service: 'cache.open_food_facts')]
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
        #[Autowire('%open_food_facts.base_url%')]
        private readonly string $baseUrl,
        #[Autowire('%open_food_facts.user_agent%')]
        private readonly string $userAgent,
    ) {
    }

    /**
     * Cherche les allergènes d'un produit par code-barres.
     * Ne lève jamais d'exception : en cas d'indisponibilité, renvoie un
     * résultat au statut ERREUR que l'appelant traite comme « non vérifié ».
     */
    public function chercherAllergenes(string $codeBarres): ResultatProduit
    {
        $code = trim($codeBarres);
        if ($code === '' || !ctype_digit($code)) {
            return ResultatProduit::introuvable();
        }

        try {
            return $this->cache->get('off_produit_'.$code, function (ItemInterface $item) use ($code): ResultatProduit {
                $item->expiresAfter(604800); // 7 jours

                return $this->interroger($code);
            });
        } catch (\Throwable $e) {
            // L'exception remonte hors du cache : le résultat n'est donc PAS mis en cache.
            $this->logger->warning('Open Food Facts indisponible pour {code} : {message}', [
                'code' => $code,
                'message' => $e->getMessage(),
            ]);

            return ResultatProduit::erreur();
        }
    }

    private function interroger(string $code): ResultatProduit
    {
        $response = $this->client->request('GET', sprintf('%s/api/v2/product/%s.json', $this->baseUrl, $code), [
            'headers' => ['User-Agent' => $this->userAgent],
            'query' => ['fields' => 'product_name,allergens_tags'],
            'timeout' => 8,
        ]);

        // getStatusCode() ne lève pas d'exception (contrairement à toArray()).
        if ($response->getStatusCode() === 404) {
            return ResultatProduit::introuvable();
        }

        // toArray() lève sur 3xx/4xx/5xx (hors 404 déjà traité) et sur JSON invalide.
        $data = $response->toArray();

        if (($data['status'] ?? 0) !== 1 || !isset($data['product'])) {
            return ResultatProduit::introuvable();
        }

        $produit = $data['product'];
        $allergenes = $this->mapperAllergenes($produit['allergens_tags'] ?? []);

        return ResultatProduit::trouve($allergenes, $produit['product_name'] ?? null);
    }

    /**
     * @param string[] $tags tags Open Food Facts (ex. « en:milk », « fr:gluten »)
     * @return Allergene[] allergènes internes distincts
     */
    private function mapperAllergenes(array $tags): array
    {
        $allergenes = [];
        foreach ($tags as $tag) {
            // Retire le préfixe de langue « xx: » éventuel.
            $sansLangue = str_contains($tag, ':') ? substr($tag, strpos($tag, ':') + 1) : $tag;
            $allergene = self::CORRESPONDANCE[strtolower($sansLangue)] ?? null;
            if ($allergene !== null) {
                $allergenes[$allergene->value] = $allergene;
            }
        }

        return array_values($allergenes);
    }
}
