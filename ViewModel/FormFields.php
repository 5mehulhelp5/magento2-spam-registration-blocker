<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\ViewModel;

use Magento\Framework\View\Element\Block\ArgumentInterface;
use Mconnect\SpamRegistrationBlocker\Model\Config;
use Mconnect\SpamRegistrationBlocker\Model\Guard;
use Mconnect\SpamRegistrationBlocker\Model\TimeToken;

class FormFields implements ArgumentInterface
{
    /** @var Config */
    private $config;

    /** @var TimeToken */
    private $timeToken;

    public function __construct(Config $config, TimeToken $timeToken)
    {
        $this->config = $config;
        $this->timeToken = $timeToken;
    }

    public function isHoneypotEnabled(): bool
    {
        return $this->config->isHoneypotEnabled();
    }

    public function isTimerEnabled(): bool
    {
        return $this->config->isTimerEnabled();
    }

    public function getHoneypotName(): string
    {
        return Guard::HONEYPOT_FIELD;
    }

    public function getTokenName(): string
    {
        return Guard::TOKEN_FIELD;
    }

    public function getToken(): string
    {
        return $this->timeToken->create();
    }
}
