<?php

namespace App\Services\Api;

use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use UnexpectedValueException;

class SicomJwtService
{
    public const ISSUER = 'cnm-estatistica';
    public const AUDIENCE = 'sicom';

    /**
     * @param  array{sub: string, email: string, name: string, tenant_id: string, sinodal: bool}  $claims
     */
    public static function emitir(array $claims): string
    {
        $now = time();
        $ttl = self::ttlSeconds();

        $payload = [
            'iss' => self::ISSUER,
            'aud' => self::AUDIENCE,
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'jti' => (string) Str::uuid(),
            'sub' => $claims['sub'],
            'email' => $claims['email'],
            'name' => $claims['name'],
            'tenant_id' => $claims['tenant_id'],
            'sinodal' => (bool) $claims['sinodal'],
        ];

        return self::encode($payload, self::secret());
    }

    public static function secret(): string
    {
        $secret = (string) config('services.sicom.jwt_secret');

        if ($secret === '') {
            throw new RuntimeException('SICOM_JWT_SECRET não configurado.');
        }

        return $secret;
    }

    public static function ttlSeconds(): int
    {
        return max(30, (int) config('services.sicom.jwt_ttl', 120));
    }

    /**
     * @return array<string, mixed>
     */
    public static function decode(string $jwt): array
    {
        return self::decodeWithSecret($jwt, self::secret());
    }

    /**
     * @return array<string, mixed>
     */
    public static function decodeWithSecret(string $jwt, string $secret): array
    {
        $parts = explode('.', $jwt);

        if (count($parts) !== 3) {
            throw new InvalidArgumentException('JWT inválido.');
        }

        [$headb64, $payloadb64, $sigb64] = $parts;
        $header = json_decode(self::urlsafeB64Decode($headb64), true);

        if (!is_array($header) || ($header['alg'] ?? null) !== 'HS256') {
            throw new UnexpectedValueException('Algoritmo JWT não suportado.');
        }

        $expected = self::urlsafeB64Encode(
            hash_hmac('sha256', $headb64 . '.' . $payloadb64, $secret, true)
        );

        if (!hash_equals($expected, $sigb64)) {
            throw new UnexpectedValueException('Assinatura JWT inválida.');
        }

        $payload = json_decode(self::urlsafeB64Decode($payloadb64), true, 512, JSON_THROW_ON_ERROR);

        if (!is_array($payload)) {
            throw new UnexpectedValueException('Payload JWT inválido.');
        }

        $now = time();

        if (isset($payload['nbf']) && $now < (int) $payload['nbf']) {
            throw new UnexpectedValueException('JWT ainda não é válido.');
        }

        if (isset($payload['exp']) && $now >= (int) $payload['exp']) {
            throw new UnexpectedValueException('JWT expirado.');
        }

        if (($payload['iss'] ?? null) !== self::ISSUER) {
            throw new UnexpectedValueException('Emissor JWT inválido.');
        }

        if (($payload['aud'] ?? null) !== self::AUDIENCE) {
            throw new UnexpectedValueException('Audiência JWT inválida.');
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private static function encode(array $payload, string $secret): string
    {
        $header = ['typ' => 'JWT', 'alg' => 'HS256'];
        $segments = [
            self::urlsafeB64Encode(json_encode($header, JSON_THROW_ON_ERROR)),
            self::urlsafeB64Encode(json_encode($payload, JSON_THROW_ON_ERROR)),
        ];
        $signingInput = implode('.', $segments);
        $signature = hash_hmac('sha256', $signingInput, $secret, true);
        $segments[] = self::urlsafeB64Encode($signature);

        return implode('.', $segments);
    }

    private static function urlsafeB64Encode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    private static function urlsafeB64Decode(string $data): string
    {
        $remainder = strlen($data) % 4;

        if ($remainder) {
            $data .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($data, '-_', '+/'), true);

        if ($decoded === false) {
            throw new InvalidArgumentException('Base64 JWT inválido.');
        }

        return $decoded;
    }
}
