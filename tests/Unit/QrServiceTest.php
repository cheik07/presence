<?php

namespace Tests\Unit;

use App\Services\QrService;
use Tests\TestCase;

/**
 * M3 — Tests unitaires du QrService.
 *
 * Couverture :
 *   ✓ code valide  → valid=true, uuid et jour retournés
 *   ✓ signature falsifiée (1 bit modifié) → invalid_signature
 *   ✓ mauvais jour (day tampering) → invalid_signature car le jour est signé
 *   ✓ format invalide (trop de segments, day=0, day=8)
 *   ✓ generateAll produit exactement N codes indexés 1-N
 *   ✓ codes de jours différents sont distincts
 *   ✓ secret différent → invalid_signature
 */
class QrServiceTest extends TestCase
{
    private string $uuid   = 'a1b2c3d4-e5f6-7890-abcd-ef1234567890';
    private string $secret = 'test-secret-do-not-use-in-production';

    // ─── generate / parseAndVerify ─────────────────────────────────────────

    /** Code généré pour jour 1 → parseAndVerify retourne valid=true */
    public function test_valid_code_day1(): void
    {
        $content = QrService::generate($this->uuid, 1, $this->secret);
        $result  = QrService::parseAndVerify($content, $this->secret);

        $this->assertTrue($result['valid']);
        $this->assertSame($this->uuid, $result['uuid']);
        $this->assertSame(1, $result['day']);
    }

    /** Code généré pour jour 3 → parseAndVerify retourne valid=true avec day=3 */
    public function test_valid_code_day3(): void
    {
        $content = QrService::generate($this->uuid, 3, $this->secret);
        $result  = QrService::parseAndVerify($content, $this->secret);

        $this->assertTrue($result['valid']);
        $this->assertSame(3, $result['day']);
    }

    /** La signature contient exactement 16 caractères base64url */
    public function test_signature_length_is_16(): void
    {
        $content   = QrService::generate($this->uuid, 1, $this->secret);
        $signature = explode('.', $content)[2];

        $this->assertSame(16, strlen($signature));
        // Doit être base64url (pas de +, /, =)
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-_]{16}$/', $signature);
    }

    /** La longueur totale est ~55 caractères (uuid=36, day=1, sig=16, dots=2) */
    public function test_content_length_for_single_digit_day(): void
    {
        $content = QrService::generate($this->uuid, 1, $this->secret);
        // 36 + 1 + 1 + 1 + 16 = 55
        $this->assertSame(55, strlen($content));
    }

    // ─── Falsification de signature ────────────────────────────────────────

    /** Modifier 1 caractère de la signature → invalid_signature */
    public function test_forged_signature(): void
    {
        $content = QrService::generate($this->uuid, 1, $this->secret);
        $parts   = explode('.', $content);

        // Modifier le dernier caractère de la signature
        $parts[2] = substr($parts[2], 0, -1) . ($parts[2][-1] === 'A' ? 'B' : 'A');
        $forged   = implode('.', $parts);

        $result = QrService::parseAndVerify($forged, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_signature', $result['reason']);
    }

    /** Remplacer la signature par une chaîne quelconque → invalid_signature */
    public function test_replaced_signature(): void
    {
        $content = QrService::generate($this->uuid, 2, $this->secret);
        $parts   = explode('.', $content);
        $parts[2] = 'AAAAAAAAAAAAAAAA'; // 16 chars aléatoires
        $forged   = implode('.', $parts);

        $result = QrService::parseAndVerify($forged, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_signature', $result['reason']);
    }

    // ─── Mauvais jour (day tampering) ──────────────────────────────────────

    /**
     * Modifier le numéro de jour sans re-signer → invalid_signature.
     * Le jour étant inclus dans le message HMAC, tout changement invalide la signature.
     */
    public function test_wrong_day_tampering(): void
    {
        // Code généré pour jour 1
        $content = QrService::generate($this->uuid, 1, $this->secret);
        $parts   = explode('.', $content);

        // Changer le jour à 2 sans toucher la signature
        $parts[1] = '2';
        $tampered = implode('.', $parts);

        $result = QrService::parseAndVerify($tampered, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_signature', $result['reason']);
    }

    /** Code du jour 1 ne valide pas avec le secret d'un autre événement */
    public function test_wrong_secret(): void
    {
        $content = QrService::generate($this->uuid, 1, $this->secret);
        $result  = QrService::parseAndVerify($content, 'autre-secret-event');

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_signature', $result['reason']);
    }

    // ─── Formats invalides ─────────────────────────────────────────────────

    /** Contenu vide → invalid_format */
    public function test_empty_content(): void
    {
        $result = QrService::parseAndVerify('', $this->secret);
        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_format', $result['reason']);
    }

    /** Trop peu de segments → invalid_format */
    public function test_too_few_segments(): void
    {
        $result = QrService::parseAndVerify('something.else', $this->secret);
        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_format', $result['reason']);
    }

    /** Jour = 0 → invalid_format (hors plage 1-7) */
    public function test_day_zero(): void
    {
        $content = $this->uuid . '.0.AAAAAAAAAAAAAAAA';
        $result  = QrService::parseAndVerify($content, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_format', $result['reason']);
    }

    /** Jour = 8 → invalid_format (hors plage 1-7) */
    public function test_day_eight(): void
    {
        $content = $this->uuid . '.8.AAAAAAAAAAAAAAAA';
        $result  = QrService::parseAndVerify($content, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_format', $result['reason']);
    }

    /** Jour non-numérique → invalid_format */
    public function test_non_numeric_day(): void
    {
        $content = $this->uuid . '.x.AAAAAAAAAAAAAAAA';
        $result  = QrService::parseAndVerify($content, $this->secret);

        $this->assertFalse($result['valid']);
        $this->assertSame('invalid_format', $result['reason']);
    }

    // ─── generateAll ───────────────────────────────────────────────────────

    /** generateAll(3) retourne exactement 3 codes indexés 1, 2, 3 */
    public function test_generate_all_produces_correct_count(): void
    {
        $codes = QrService::generateAll($this->uuid, 3, $this->secret);

        $this->assertCount(3, $codes);
        $this->assertArrayHasKey(1, $codes);
        $this->assertArrayHasKey(2, $codes);
        $this->assertArrayHasKey(3, $codes);
    }

    /** Chaque code de generateAll est valide par parseAndVerify */
    public function test_generate_all_codes_are_all_valid(): void
    {
        $codes = QrService::generateAll($this->uuid, 5, $this->secret);

        foreach ($codes as $day => $content) {
            $result = QrService::parseAndVerify($content, $this->secret);
            $this->assertTrue($result['valid'], "Code jour {$day} invalide");
            $this->assertSame($day, $result['day']);
        }
    }

    /** Deux jours différents produisent des codes différents */
    public function test_different_days_produce_different_codes(): void
    {
        $code1 = QrService::generate($this->uuid, 1, $this->secret);
        $code2 = QrService::generate($this->uuid, 2, $this->secret);

        $this->assertNotSame($code1, $code2);
    }

    /** generateAll est plafonné à 7 jours même si daysCount > 7 */
    public function test_generate_all_capped_at_7(): void
    {
        $codes = QrService::generateAll($this->uuid, 10, $this->secret);
        $this->assertCount(7, $codes);
    }
}
