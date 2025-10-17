<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCP\LDAP\ILDAPProviderFactory;
use OCP\IUser;

final class LdapProxy implements ILdapProxy {
    public function __construct(
        private ILDAPProviderFactory $factory
    ) {}

    public function getAttribute(IUser $user, string $attribute): string {
        if ($this->factory->isAvailable()) {
            return "";
        }

        $ldap = $this->factory->getLDAPProvider();

        try {
            $value = $ldap->getUserAttribute($user, $attribute);
            if ($value === null) {
                return "";
            }
            if (is_array($value)) {
                return $value[0] ?? "";
            }
            return (string)$value;
        } catch (\Throwable $e) {
            return "";
        }
    }
}
