<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Model;

use Magento\Framework\App\RequestInterface;
use Magento\Framework\HTTP\PhpEnvironment\RemoteAddress;
use Psr\Log\LoggerInterface;

class Guard
{
    public const HONEYPOT_FIELD = 'mcsrb_website';
    public const TOKEN_FIELD = 'mcsrb_token';

    public const REASON_HONEYPOT = 'honeypot';
    public const REASON_NAME_URL = 'name_url';
    public const REASON_DISPOSABLE = 'disposable_domain';
    public const REASON_RATE = 'rate_limit';

    private const NAME_URL_PATTERN = '~(https?:|://|www\.|\{\{|\}\}|[a-z0-9-]+\.[a-z]{2,}/'
        . '|\.(com|net|org|info|biz|ru|cn|xyz|top|site|online|club|shop|store|live|link|click)\b)~i';

    /** @var Config */
    private $config;

    /** @var TimeToken */
    private $timeToken;

    /** @var DomainList */
    private $domainList;

    /** @var RateLimiter */
    private $rateLimiter;

    /** @var RemoteAddress */
    private $remoteAddress;

    /** @var LoggerInterface */
    private $logger;

    public function __construct(
        Config $config,
        TimeToken $timeToken,
        DomainList $domainList,
        RateLimiter $rateLimiter,
        RemoteAddress $remoteAddress,
        LoggerInterface $logger
    ) {
        $this->config = $config;
        $this->timeToken = $timeToken;
        $this->domainList = $domainList;
        $this->rateLimiter = $rateLimiter;
        $this->remoteAddress = $remoteAddress;
        $this->logger = $logger;
    }

    /**
     * Honeypot and signed timer. Only for the storefront registration form.
     *
     * @return string|null reason code, or null when the post passes
     */
    public function checkFormFields(RequestInterface $request, ?int $storeId = null): ?string
    {
        if ($this->config->isHoneypotEnabled($storeId)) {
            $honeypot = $request->getParam(self::HONEYPOT_FIELD);
            if ($honeypot !== null && $honeypot !== '') {
                return self::REASON_HONEYPOT;
            }
        }
        if ($this->config->isTimerEnabled($storeId)) {
            $token = $request->getParam(self::TOKEN_FIELD);
            $result = $this->timeToken->check(
                is_string($token) ? $token : '',
                $this->config->getMinSeconds($storeId)
            );
            if ($result !== TimeToken::RESULT_OK) {
                return $result;
            }
        }
        return null;
    }

    /**
     * Name, disposable domain and per-IP checks. Used by the storefront form and by GraphQL.
     *
     * @return string|null reason code, or null when the registration passes
     */
    public function checkCustomerData(string $email, string $firstname, string $lastname, ?int $storeId = null): ?string
    {
        if ($this->config->isNameUrlBlockEnabled($storeId)
            && ($this->nameHasUrl($firstname) || $this->nameHasUrl($lastname))
        ) {
            return self::REASON_NAME_URL;
        }
        if ($this->config->isDisposableEnabled($storeId)
            && $this->domainList->isDisposable(DomainList::extractDomain($email), $storeId)
        ) {
            return self::REASON_DISPOSABLE;
        }
        if ($this->config->isRateEnabled($storeId)
            && $this->rateLimiter->isLimitReached(
                $this->getIp(),
                $this->config->getRateLimit($storeId),
                $this->config->getRateWindowMinutes($storeId)
            )
        ) {
            return self::REASON_RATE;
        }
        return null;
    }

    public function countRegistration(?int $storeId = null): void
    {
        if ($this->config->isRateEnabled($storeId)) {
            $this->rateLimiter->increment($this->getIp(), $this->config->getRateWindowMinutes($storeId));
        }
    }

    public function nameHasUrl(string $name): bool
    {
        return $name !== '' && (bool)preg_match(self::NAME_URL_PATTERN, $name);
    }

    public function logBlocked(string $reason, string $channel, string $email): void
    {
        $this->logger->info('Blocked customer registration', [
            'reason' => $reason,
            'channel' => $channel,
            'ip' => $this->getIp(),
            'email_domain' => DomainList::extractDomain($email),
        ]);
    }

    private function getIp(): string
    {
        return (string)$this->remoteAddress->getRemoteAddress();
    }
}
