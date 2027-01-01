<?php

declare(strict_types=1);

namespace GetApi\Resources;

use GetApi\Response;
use InvalidArgumentException;

/**
 * Pandgegevens: WOZ-waarde, energielabel en gecombineerde pandgegevens.
 *
 * Voor alle methodes geldt: splits het adres in losse delen. Zet de letter of toevoeging nooit in het huisnummer.
 * Voorbeeld: `Hooidrift 161C-03` wordt huisnummer 161, letter `C` en toevoeging `03`.
 */
class Property extends AbstractResource
{
    /**
     * WOZ-waarde van een pand, met de waarden van de laatste drie jaar.
     *
     * Let op: dit endpoint kost meer credits dan de meeste andere (10 per aanroep).
     *
     * @param string      $postcode            Nederlandse postcode, met of zonder spatie.
     * @param int         $houseNumber         Alleen het getal van het huisnummer.
     * @param string|null $houseLetter         Eén letter, bijvoorbeeld `C`.
     * @param string|null $houseNumberAddition De toevoeging zonder koppelteken, met voorloopnullen (bijvoorbeeld `03`).
     */
    public function wozValue(
        string $postcode,
        int $houseNumber,
        ?string $houseLetter = null,
        ?string $houseNumberAddition = null
    ): Response {
        return $this->transport->get('/v1/property/woz-waarde', [
            'postcode' => $this->requireNonEmpty($postcode, 'De postcode'),
        ] + $this->houseParameters($houseNumber, $houseLetter, $houseNumberAddition));
    }

    /**
     * Geregistreerd energielabel van een adres (bron: EP-Online van RVO).
     *
     * `_meta` in het antwoord vertelt of het uit de cache komt (`cached`) en of EP-Online een storing heeft (`disruption`).
     * Is EP-Online niet bereikbaar en is er geen kopie, dan volgt een UpstreamUnavailableException. De API kan tot
     * 30 seconden op EP-Online wachten; stel de time-out van je HTTP-client hoger in dan dat.
     *
     * @param string      $postcode            Nederlandse postcode, met of zonder spatie.
     * @param int         $houseNumber         Alleen het getal van het huisnummer.
     * @param string|null $houseLetter         Eén letter, bijvoorbeeld `C`.
     * @param string|null $houseNumberAddition De toevoeging zonder koppelteken, met voorloopnullen (bijvoorbeeld `03`).
     * @param bool        $live                Sla de cache en de eigen kopie over en vraag het label rechtstreeks op bij EP-Online.
     */
    public function energyLabel(
        string $postcode,
        int $houseNumber,
        ?string $houseLetter = null,
        ?string $houseNumberAddition = null,
        bool $live = false
    ): Response {
        return $this->transport->get('/v1/property/energy-label', [
            'zipcode' => $this->requireNonEmpty($postcode, 'De postcode'),
        ] + $this->houseParameters($houseNumber, $houseLetter, $houseNumberAddition) + ['live' => $live ? 'true' : null]);
    }

    /**
     * Aantallen woningen met een energielabel, verdeeld naar labelklasse, gebouwtype en bouwperiode.
     *
     * Dit zijn maandcijfers zonder adressen. Bij minder dan 10 woningen met een label volgt alleen het totaal.
     *
     * @param string $postcode Postcodegebied (`1012`) of volledige postcode (`1012LG`).
     *
     * @throws InvalidArgumentException Als dit geen postcodegebied of postcode is.
     */
    public function energyLabelsByPostcode(string $postcode): Response
    {
        $zipcode = strtoupper((string) preg_replace('/\s+/', '', $postcode));
        if (preg_match('/^[1-9][0-9]{3}([A-Z]{2})?$/D', $zipcode) !== 1) {
            throw new InvalidArgumentException('Geef een postcodegebied (1012) of een volledige postcode (1012LG) op.');
        }

        return $this->transport->get('/v1/property/energy-label/postcode/' . $zipcode);
    }

    /**
     * Gecombineerde pandgegevens: BAG, energielabel, WOZ-waarde, bestemmingsplan en omgevingsinformatie.
     *
     * @param string      $postcode            Nederlandse postcode, met of zonder spatie.
     * @param int         $houseNumber         Alleen het getal van het huisnummer.
     * @param string|null $houseLetter         Eén letter, bijvoorbeeld `C`.
     * @param string|null $houseNumberAddition De toevoeging zonder koppelteken, met voorloopnullen (bijvoorbeeld `03`).
     */
    public function details(
        string $postcode,
        int $houseNumber,
        ?string $houseLetter = null,
        ?string $houseNumberAddition = null
    ): Response {
        return $this->transport->get('/v1/property/pandgegevens', [
            'postcode' => $this->requireNonEmpty($postcode, 'De postcode'),
        ] + $this->houseParameters($houseNumber, $houseLetter, $houseNumberAddition));
    }
}
