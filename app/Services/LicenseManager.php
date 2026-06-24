<?php

namespace App\Services;

/**
 * Generates and verifies DTEX purchase/license codes.
 *
 * Code format:  DTEX-XXXXXX-XXXXXX-XXXXXX-CHECKSUM
 *
 * The first three segments are a base36 payload (expiry year+month + 6-char
 * random nonce). The final segment is the first 6 chars of an HMAC-SHA256
 * signature so the issuer can verify the code without any database or internet
 * access on the customer's server.
 *
 * Master secret key is stored in config('license.secret').
 */
class LicenseManager
{
    private string $secret;

    public function __construct()
    {
        $this->secret = (string) config('license.secret', 'dtex-default-secret-change-me');
    }

    /**
     * Generate a new purchase code valid until the given year/month.
     *
     * @param  int  $validMonths  How many months from now the code is valid (0 = lifetime)
     */
    public function generate(int $validMonths = 0): string
    {
        $expiry = $validMonths > 0
            ? now()->addMonths($validMonths)->format('Ym')   // e.g. 202712
            : '999912';                                       // effectively lifetime

        $nonce = strtoupper(substr(bin2hex(random_bytes(6)), 0, 12)); // 12 hex chars
        // Zero-pad base36 to exactly 6 chars so payload is always 18 chars
        $expiryB36 = strtoupper(str_pad(base_convert($expiry, 10, 36), 6, '0', STR_PAD_LEFT));
        $payload = $expiryB36.$nonce;

        $p1 = substr($payload, 0, 6);
        $p2 = substr($payload, 6, 6);
        $p3 = substr($payload, 12, 6);

        $checksum = $this->checksum("{$p1}-{$p2}-{$p3}");

        return "DTEX-{$p1}-{$p2}-{$p3}-{$checksum}";
    }

    /**
     * Verify a purchase code.
     *
     * @return array{valid: bool, expired: bool, message: string}
     */
    public function verify(string $code): array
    {
        $code = strtoupper(trim($code));

        if (! preg_match('/^DTEX-([A-Z0-9]{6})-([A-Z0-9]{6})-([A-Z0-9]{6})-([A-Z0-9]{6})$/', $code, $m)) {
            return ['valid' => false, 'expired' => false, 'message' => 'Invalid code format. Expected: DTEX-XXXX-XXXX-XXXX-XXXX'];
        }

        [, $p1, $p2, $p3, $givenChecksum] = $m;

        // Verify signature
        $expected = $this->checksum("{$p1}-{$p2}-{$p3}");
        if (! hash_equals($expected, $givenChecksum)) {
            return ['valid' => false, 'expired' => false, 'message' => 'Invalid purchase code. Please check and try again.'];
        }

        // Decode expiry from the first chars of the payload
        $payload = $p1.$p2.$p3;
        try {
            $expiryBase36 = substr($payload, 0, 6);
            $expiryYm = (string) base_convert($expiryBase36, 36, 10);
            $year = (int) substr($expiryYm, 0, 4);
            $month = (int) substr($expiryYm, 4, 2);
            $expiryDate = \Carbon\Carbon::create($year, $month, 1)->endOfMonth();
        } catch (\Throwable) {
            return ['valid' => false, 'expired' => false, 'message' => 'Could not decode expiry from code.'];
        }

        if (now()->gt($expiryDate)) {
            return ['valid' => false, 'expired' => true, 'message' => 'This purchase code expired on '.$expiryDate->format('M Y').'.'];
        }

        return [
            'valid' => true,
            'expired' => false,
            'message' => 'Valid — expires '.($year >= 9999 ? 'never (lifetime)' : $expiryDate->format('M Y')).'.',
        ];
    }

    private function checksum(string $payload): string
    {
        return strtoupper(substr(hash_hmac('sha256', $payload, $this->secret), 0, 6));
    }
}
