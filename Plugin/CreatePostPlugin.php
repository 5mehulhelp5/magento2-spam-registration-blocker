<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Plugin;

use Magento\Customer\Controller\Account\CreatePost;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Message\ManagerInterface;
use Mconnect\SpamRegistrationBlocker\Model\Config;
use Mconnect\SpamRegistrationBlocker\Model\Guard;

/**
 * Runs the spam checks before the storefront registration form post creates an account.
 */
class CreatePostPlugin
{
    /** @var Config */
    private $config;

    /** @var Guard */
    private $guard;

    /** @var RedirectFactory */
    private $redirectFactory;

    /** @var ManagerInterface */
    private $messageManager;

    public function __construct(
        Config $config,
        Guard $guard,
        RedirectFactory $redirectFactory,
        ManagerInterface $messageManager
    ) {
        $this->config = $config;
        $this->guard = $guard;
        $this->redirectFactory = $redirectFactory;
        $this->messageManager = $messageManager;
    }

    /**
     * @return mixed
     */
    public function aroundExecute(CreatePost $subject, callable $proceed)
    {
        if (!$this->config->isEnabled()) {
            return $proceed();
        }
        $request = $subject->getRequest();
        $email = $this->param($request->getParam('email'));
        $reason = $this->guard->checkFormFields($request);
        if ($reason === null) {
            $reason = $this->guard->checkCustomerData(
                $email,
                $this->param($request->getParam('firstname')),
                $this->param($request->getParam('lastname'))
            );
        }
        if ($reason === null) {
            return $proceed();
        }
        $this->guard->logBlocked($reason, 'storefront', $email);
        $this->messageManager->addErrorMessage(__('We could not create your account. Please try again.'));
        return $this->redirectFactory->create()->setPath('customer/account/create', ['_secure' => true]);
    }

    /**
     * @param mixed $value
     */
    private function param($value): string
    {
        return is_string($value) ? $value : '';
    }
}
