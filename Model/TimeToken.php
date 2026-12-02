<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Model;

use Magento\Framework\Encryption\EncryptorInterface;

/**
 * Signed form timestamp: "<unix time>.<HMAC-SHA256>". The HMAC key is the store's crypt key
 * (app/etc/env.php crypt/key), used through EncryptorInterface::hash().
 */
class TimeToken
{
    public const RESULT_OK = 'ok';
    public const RESULT_MISSING = 'token_missing';
    public const RESULT_INVALID = 'token_invalid';
    public const RESULT_TOO_FAST = 'too_fast';

    /** A token older than this is treated as invalid, so one harvested token cannot be reused forever. */
    private const MAX_AGE_SECONDS = 86400;

    /** Allowed clock difference for a token that looks like it comes from the future. */
    private const FUTURE_TOLERANCE_SECONDS = 60;

    /** @var EncryptorInterface */
    private $encryptor;

    public function __construct(EncryptorInterface $encryptor)
    {
        $this->encryptor = $encryptor;
    }

    public function create(): string
    {
        $time = (string)time();
        return $time . '.' . $this->sign($time);
    }

    public function check(string $token, int $minSeconds): string
    {
        $token = trim($token);
        if ($token === '') {
            return self::RESULT_MISSING;
        }
        if (!preg_match('/^(\d{1,12})\.([a-f0-9]{64})$/', $token, $parts)) {
            return self::RESULT_INVALID;
        }
        if (!hash_equals($this->sign($parts[1]), $parts[2])) {
            return self::RESULT_INVALID;
        }
        $age = time() - (int)$parts[1];
        if ($age < -self::FUTURE_TOLERANCE_SECONDS || $age > self::MAX_AGE_SECONDS) {
            return self::RESULT_INVALID;
        }
        if ($age < $minSeconds) {
            return self::RESULT_TOO_FAST;
        }
        return self::RESULT_OK;
    }

    private function sign(string $time): string
    {
        return (string)$this->encryptor->hash('mconnect_spam_registration_blocker|' . $time);
    }
}
