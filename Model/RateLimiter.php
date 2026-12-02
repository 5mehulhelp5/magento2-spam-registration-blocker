<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Model;

use Magento\Framework\App\CacheInterface;

/**
 * Counts new accounts per IP in the Magento cache. Fixed, clock-aligned windows:
 * with a 60 minute window the count resets at the start of every hour.
 */
class RateLimiter
{
    private const KEY_PREFIX = 'mconnect_srb_rate_';

    /** @var CacheInterface */
    private $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    public function isLimitReached(string $ip, int $limit, int $windowMinutes): bool
    {
        if ($ip === '' || $limit <= 0) {
            return false;
        }
        return $this->getCount($ip, $windowMinutes) >= $limit;
    }

    public function increment(string $ip, int $windowMinutes): void
    {
        if ($ip === '') {
            return;
        }
        $window = max(1, $windowMinutes) * 60;
        $now = time();
        $lifetime = max(1, $window - ($now % $window));
        $count = $this->getCount($ip, $windowMinutes) + 1;
        $this->cache->save((string)$count, $this->key($ip, $windowMinutes), [], $lifetime);
    }

    private function getCount(string $ip, int $windowMinutes): int
    {
        return (int)$this->cache->load($this->key($ip, $windowMinutes));
    }

    private function key(string $ip, int $windowMinutes): string
    {
        $window = max(1, $windowMinutes) * 60;
        $bucket = intdiv(time(), $window);
        return self::KEY_PREFIX . sha1($ip) . '_' . $window . '_' . $bucket;
    }
}
