<?php

namespace App\Services;

/**
 * Service QR — génération et vérification des codes de présence.
 *
 * FORMAT DU CONTENU QR :  {uuid}.{jour}.{signature}
 *
 *   uuid      : identifiant public du participant (uuid4, 36 car.)
 *   jour      : numéro du jour de présence, 1 à 7 (1 car.)
 *   signature : HMAC-SHA256 de "{uuid}.{jour}" avec le secret de l'événement,
 *               tronqué à 16 caractères en base64url (sans padding)
 *
 *   Longueur totale : 36 + 1 + 1 + 1 + 16 = 55 caractères.
 *
 * SÉCURITÉ :
 *   - Le jour est inclus dans le message signé → changer le jour invalide la signature.
 *   - La comparaison utilise hash_equals (temps constant → résistant au timing attack).
 *   - Le secret d'événement n'est jamais exposé dans les réponses HTTP.
 *   - Un code peut être copié (screenshot), mais un seul pointage par jour est accepté.
 */
class QrService
{
    /**
     * Génère le contenu textuel d'un QR code pour un participant et un jour donné.
     *
     * @param  string $uuid   Identifiant public du participant
     * @param  int    $day    Numéro du jour (1–7)
     * @param  string $secret Secret HMAC de l'événement (qr_secret)
     * @return string         Contenu à encoder dans le QR (≈ 55 caractères)
     */
    public static function generate(string $uuid, int $day, string $secret): string
    {
        $signature = self::sign($uuid, $day, $secret);
        return "{$uuid}.{$day}.{$signature}";
    }

    /**
     * Génère tous les contenus QR pour un participant (jours 1 à $daysCount).
     *
     * Appelé à l'inscription. Ainsi, si l'événement est prolongé, les participants
     * disposent déjà des codes des jours supplémentaires sans se reconnecter.
     *
     * @param  string $uuid      Identifiant public du participant
     * @param  int    $daysCount Nombre total de jours de l'événement (max 7)
     * @param  string $secret    Secret HMAC de l'événement
     * @return array<int, string> Tableau indexé par numéro de jour (1-based)
     */
    public static function generateAll(string $uuid, int $daysCount, string $secret): array
    {
        $codes = [];
        for ($day = 1; $day <= min($daysCount, 7); $day++) {
            $codes[$day] = self::generate($uuid, $day, $secret);
        }
        return $codes;
    }

    /**
     * Analyse et vérifie la signature d'un contenu QR scanné.
     *
     * Ne vérifie PAS si le jour correspond au jour actuel — c'est le rôle du contrôleur
     * de scan (M5) qui connaît l'événement et la date du jour.
     *
     * @param  string $content Contenu brut lu par la caméra
     * @param  string $secret  Secret HMAC de l'événement
     * @return array{
     *   valid: bool,
     *   uuid?: string,
     *   day?: int,
     *   reason?: string
     * }
     */
    public static function parseAndVerify(string $content, string $secret): array
    {
        // Le contenu doit avoir exactement 3 parties séparées par des points.
        // On limite l'explosion à 4 pour détecter un format invalide (trop de points).
        $parts = explode('.', $content);

        // UUID v4 contient des tirets mais pas de points.
        // Format attendu : uuid(36) . jour(1) . signature(16) → 3 segments.
        // Mais UUID contient 4 tirets, pas de points → on a exactement 3 segments.
        if (count($parts) !== 3) {
            return [
                'valid'  => false,
                'reason' => 'invalid_format',
            ];
        }

        [$uuid, $dayRaw, $givenSignature] = $parts;

        // Valider que le jour est bien un entier entre 1 et 7
        if (!ctype_digit($dayRaw) || (int)$dayRaw < 1 || (int)$dayRaw > 7) {
            return [
                'valid'  => false,
                'reason' => 'invalid_format',
            ];
        }

        $day = (int) $dayRaw;

        // Recalculer la signature attendue et comparer en temps constant
        $expectedSignature = self::sign($uuid, $day, $secret);

        if (!hash_equals($expectedSignature, $givenSignature)) {
            return [
                'valid'  => false,
                'reason' => 'invalid_signature',
            ];
        }

        return [
            'valid' => true,
            'uuid'  => $uuid,
            'day'   => $day,
        ];
    }

    // ─── Méthode interne ─────────────────────────────────────────────────────

    /**
     * Calcule la signature HMAC-SHA256 et la tronque à 16 caractères base64url.
     *
     * - raw=true  → sortie binaire (32 octets)
     * - base64url → '+' → '-', '/' → '_', sans '='
     * - substr 0-16 → ~12 octets d'entropie effective, suffisant ici
     */
    private static function sign(string $uuid, int $day, string $secret): string
    {
        $message = "{$uuid}.{$day}";
        $hmacBinary = hash_hmac('sha256', $message, $secret, true);
        $base64url = rtrim(strtr(base64_encode($hmacBinary), '+/', '-_'), '=');
        return substr($base64url, 0, 16);
    }
}
