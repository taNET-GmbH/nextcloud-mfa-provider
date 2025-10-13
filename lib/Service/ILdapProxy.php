<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

interface ILdapProxy {
    public function getAttribute(IUser $user, string $attribute): ?string;
}
