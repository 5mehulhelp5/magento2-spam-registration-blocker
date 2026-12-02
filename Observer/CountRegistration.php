<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Mconnect\SpamRegistrationBlocker\Model\Guard;

/**
 * customer_register_success is dispatched by the storefront CreatePost controller after the account is saved.
 * Adds one to the per-IP counter.
 */
class CountRegistration implements ObserverInterface
{
    /** @var Guard */
    private $guard;

    public function __construct(Guard $guard)
    {
        $this->guard = $guard;
    }

    public function execute(Observer $observer)
    {
        $this->guard->countRegistration();
    }
}
