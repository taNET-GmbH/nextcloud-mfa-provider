<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCP\IUser;

interface IChallengeStore {
    public function storeChallenge(IUser $user, string $challenge, int $ttlSeconds = 60): void;
    public function validateChallenge(IUser $user, string $challenge): bool;
    public function hasChallenge(IUser $user): bool;
    public function clearChallenge(IUser $user): void;
    public function startSendCooldown(IUser $user, int $ttlSeconds): void;
    public function isSendCooldownActive(IUser $user): bool;
}
