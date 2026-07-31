<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCP\IUser;

interface IChannel {
    public function getName(): string;
    public function isEnabled(): bool;
    public function send(string $challenge, IUser $user): bool;
}
