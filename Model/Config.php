<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

class Config
{
    private const PREFIX = 'mconnect_spam_registration_blocker/';

    /** @var ScopeConfigInterface */
    private $scopeConfig;

    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    public function isEnabled(?int $storeId = null): bool
    {
        return $this->flag('general/enabled', $storeId);
    }

    public function isHoneypotEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('honeypot/enabled', $storeId);
    }

    public function isTimerEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('timer/enabled', $storeId);
    }

    public function getMinSeconds(?int $storeId = null): int
    {
        return max(0, (int)$this->value('timer/min_seconds', $storeId));
    }

    public function isDisposableEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('disposable/enabled', $storeId);
    }

    public function getExtraDomains(?int $storeId = null): string
    {
        return (string)$this->value('disposable/extra_domains', $storeId);
    }

    public function getAllowDomains(?int $storeId = null): string
    {
        return (string)$this->value('disposable/allow_domains', $storeId);
    }

    public function isRateEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('rate/enabled', $storeId) && $this->getRateLimit($storeId) > 0;
    }

    public function getRateLimit(?int $storeId = null): int
    {
        return max(0, (int)$this->value('rate/limit', $storeId));
    }

    public function getRateWindowMinutes(?int $storeId = null): int
    {
        return max(1, (int)$this->value('rate/window_minutes', $storeId));
    }

    public function isNameUrlBlockEnabled(?int $storeId = null): bool
    {
        return $this->isEnabled($storeId) && $this->flag('names/block_urls', $storeId);
    }

    private function flag(string $path, ?int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * @return mixed
     */
    private function value(string $path, ?int $storeId)
    {
        return $this->scopeConfig->getValue(self::PREFIX . $path, ScopeInterface::SCOPE_STORE, $storeId);
    }
}
