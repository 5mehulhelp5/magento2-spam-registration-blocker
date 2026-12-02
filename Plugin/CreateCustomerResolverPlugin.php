<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Plugin;

use Magento\CustomerGraphQl\Model\Resolver\CreateCustomer;
use Magento\Framework\GraphQl\Config\Element\Field;
use Magento\Framework\GraphQl\Exception\GraphQlInputException;
use Magento\Framework\GraphQl\Schema\Type\ResolveInfo;
use Mconnect\SpamRegistrationBlocker\Model\Config;
use Mconnect\SpamRegistrationBlocker\Model\Guard;

/**
 * Covers the createCustomer and createCustomerV2 mutations (both use this resolver class).
 * Honeypot and timer are not applied here; name, disposable domain and per-IP checks are.
 */
class CreateCustomerResolverPlugin
{
    /** @var Config */
    private $config;

    /** @var Guard */
    private $guard;

    public function __construct(Config $config, Guard $guard)
    {
        $this->config = $config;
        $this->guard = $guard;
    }

    /**
     * @param mixed $context
     * @return mixed
     * @throws GraphQlInputException
     */
    public function aroundResolve(
        CreateCustomer $subject,
        callable $proceed,
        Field $field,
        $context,
        ResolveInfo $info,
        ?array $value = null,
        ?array $args = null
    ) {
        $storeId = (int)$context->getExtensionAttributes()->getStore()->getId();
        if (!$this->config->isEnabled($storeId)) {
            return $proceed($field, $context, $info, $value, $args);
        }
        $input = isset($args['input']) && is_array($args['input']) ? $args['input'] : [];
        $email = $this->field($input, 'email');
        $reason = $this->guard->checkCustomerData(
            $email,
            $this->field($input, 'firstname'),
            $this->field($input, 'lastname'),
            $storeId
        );
        if ($reason !== null) {
            $this->guard->logBlocked($reason, 'graphql', $email);
            throw new GraphQlInputException(__('We could not create your account. Please try again.'));
        }
        $result = $proceed($field, $context, $info, $value, $args);
        $this->guard->countRegistration($storeId);
        return $result;
    }

    private function field(array $input, string $key): string
    {
        return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
    }
}
