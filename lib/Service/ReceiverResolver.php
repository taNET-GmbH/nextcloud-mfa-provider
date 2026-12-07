<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\Settings\AdminOptions;
use OCP\Accounts\IAccountManager;
use OCP\IAppConfig;
use OCP\IUser;

final class ReceiverResolver implements IReceiverResolver {

    public function __construct(
        private IAppConfig $config,
        private IAccountManager $accountManager,
        private ILdapProxy $ldapProxy
    ) {}

    #[\Override]
    public function getPhone(IUser $user): string {
        if (AdminOptions::getBool($this->config, 'ldap_enable')) {
            $ldapField = AdminOptions::getString($this->config, 'ldap_field');
            return $this->ldapProxy->getAttribute($user, $ldapField);
        }
        return $this->getAccountProperty($user, IAccountManager::PROPERTY_PHONE);
    }

    #[\Override]
    public function getEmail(IUser $user): string {
        return $this->getAccountProperty($user, IAccountManager::PROPERTY_EMAIL);
    }

    private function getAccountProperty(IUser $user, string $property): string {
        return $this->accountManager->getAccount($user)->getProperty($property)->getValue();
    }
}
