<?php

declare(strict_types=1);

namespace GetApi\Resources;

use GetApi\Response;
use InvalidArgumentException;

/**
 * ISDE-meldcodes van RVO: producten en subsidiebedragen.
 */
class Isde extends AbstractResource
{
    private const PRODUCT_TYPES = ['warmtepomp', 'zonneboiler', 'isolatie', 'glas', 'ventilatie'];

    /**
     * Zoek op merk, type of (een deel van) een meldcode. Elk woord moet voorkomen.
     *
     * @param string      $query Zoektekst van 2 tot 100 tekens.
     * @param string|null $soort `warmtepomp`, `zonneboiler`, `isolatie`, `glas` of `ventilatie` (optioneel).
     * @param int|null    $limit Maximaal aantal resultaten (1 tot 100). Laat leeg voor de standaardwaarde van de API.
     *
     * @throws InvalidArgumentException Als de zoektekst, de soort of de limiet ongeldig is.
     */
    public function search(string $query, ?string $soort = null, ?int $limit = null): Response
    {
        $length = mb_strlen($query);
        if ($length < 2 || $length > 100) {
            throw new InvalidArgumentException('De zoektekst moet tussen 2 en 100 tekens lang zijn.');
        }
        if ($soort !== null && !in_array($soort, self::PRODUCT_TYPES, true)) {
            throw new InvalidArgumentException('De soort moet een van deze zijn: ' . implode(', ', self::PRODUCT_TYPES) . '.');
        }
        if ($limit !== null && ($limit < 1 || $limit > 100)) {
            throw new InvalidArgumentException('De limiet moet tussen 1 en 100 liggen.');
        }

        return $this->transport->get('/v1/isde/meldcodes', ['q' => $query, 'soort' => $soort, 'limit' => $limit]);
    }

    /**
     * Productgegevens en subsidiebedrag bij een meldcode. `results` is een lijst: RVO gebruikt een code soms vaker.
     *
     * @param string $meldcode De meldcode, bijvoorbeeld `KA01209`.
     */
    public function get(string $meldcode): Response
    {
        return $this->transport->get('/v1/isde/meldcodes/' . rawurlencode($this->requireNonEmpty($meldcode, 'De meldcode')));
    }
}
