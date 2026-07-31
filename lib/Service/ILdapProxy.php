<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCP\IUser;

interface ILdapProxy {
    public function getAttribute(IUser $user, string $attribute): string;
}
