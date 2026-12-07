<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Accounts\IAccountManager;
use OCP\IConfig;
use OCP\IUser;

final class ReceiverResolver implements IReceiverResolver {

    public function __construct(
        private IConfig $config,
        private IAccountManager $accountManager,
        private ILdapProxy $ldapProxy
    ) {}

    #[\Override]
    public function getPhone(IUser $user): string {
        if ($this->config->getAppValue(Application::APP_ID, 'ldap_enable') === '1') {
            $ldapField = $this->config->getAppValue(Application::APP_ID, 'ldap_field');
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
