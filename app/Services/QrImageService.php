<?php

namespace App\Services;

use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;

/**
 * Service d'image QR — encapsule chillerlan/php-qrcode v6.
 *
 * Produit un SVG inline directement intégrable dans le HTML via {!! $svg !!}.
 * Aucune dépendance GD/Imagick requise — pure PHP.
 */
class QrImageService
{
    /**
     * Génère le SVG inline d'un QR code à partir de son contenu textuel.
     *
     * @param  string $content Contenu à encoder (sortie de QrService::generate)
     * @param  int    $scale   Taille d'un module en unités SVG (défaut 5)
     * @return string          Chaîne SVG sans <?xml ?>, prête pour {!! $svg !!}
     */
    public static function svg(string $content, int $scale = 5): string
    {
        $options = new QROptions([
            // ── Sortie SVG ──
            'outputInterface'  => QRMarkupSVG::class,
            'outputBase64'     => false,         // Retourner le SVG brut, pas un data-URI
            'svgAddXmlHeader'  => false,          // Pas d'en-tete XML — HTML5 safe
            'svgDefs'          => '',

            // ── Qualité / correction ──
            'eccLevel'         => EccLevel::M,   // 15 % de correction — bon équilibre

            // ── Mise en forme ──
            'scale'            => $scale,
            'addQuietzone'     => true,
            'quietzoneSize'    => 2,

            // ── Couleurs des modules (hex CSS) ──
            // Modules sombres : indigo-900 (#1e1b4b) — contraste élevé, scannable
            // Modules clairs  : blanc (#ffffff)
            'moduleValues'     => [
                QRMatrix::M_DATA_DARK        => '#1e1b4b',
                QRMatrix::M_FINDER_DARK      => '#1e1b4b',
                QRMatrix::M_SEPARATOR_DARK   => '#1e1b4b',
                QRMatrix::M_ALIGNMENT_DARK   => '#1e1b4b',
                QRMatrix::M_TIMING_DARK      => '#1e1b4b',
                QRMatrix::M_FORMAT_DARK      => '#1e1b4b',
                QRMatrix::M_VERSION_DARK     => '#1e1b4b',
                QRMatrix::M_QUIETZONE_DARK   => '#1e1b4b',
                QRMatrix::M_DARKMODULE       => '#1e1b4b',
                QRMatrix::M_FINDER_DOT       => '#1e1b4b',
                // Clairs
                QRMatrix::M_DATA             => '#ffffff',
                QRMatrix::M_FINDER           => '#ffffff',
                QRMatrix::M_SEPARATOR        => '#ffffff',
                QRMatrix::M_ALIGNMENT        => '#ffffff',
                QRMatrix::M_TIMING           => '#ffffff',
                QRMatrix::M_FORMAT           => '#ffffff',
                QRMatrix::M_VERSION          => '#ffffff',
                QRMatrix::M_QUIETZONE        => '#ffffff',
                QRMatrix::M_NULL             => '#ffffff',
                QRMatrix::M_DARKMODULE_LIGHT => '#ffffff',
                QRMatrix::M_FINDER_DOT_LIGHT => '#ffffff'
            ]
        ]);

        $svg = (new QRCode($options))->render($content);

        // Sécurité supplémentaire : retirer toute déclaration XML résiduelle
        return (string) preg_replace('/<\?xml[^?]*\?>\s*/i', '', (string) $svg);
    }

    /**
     * Génère un tableau de SVGs pour tous les jours d'un événement.
     *
     * @param  array<int, string> $qrContents Tableau indexé par jour (sortie de QrService::generateAll)
     * @param  int                $scale      Taille SVG
     * @return array<int, string>             Tableau de SVGs indexé par jour
     */
    public static function svgAll(array $qrContents, int $scale = 5): array
    {
        $svgs = [];
        foreach ($qrContents as $day => $content) {
            $svgs[$day] = self::svg($content, $scale);
        }
        return $svgs;
    }
}
