<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCP\IUser;

interface IReceiverResolver {
    public function getPhone(IUser $user): string;
    public function getEmail(IUser $user): string;
}
