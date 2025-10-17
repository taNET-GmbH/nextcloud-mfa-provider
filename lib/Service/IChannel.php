<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

interface IChannel {
    public function send(string $challenge, string $receiver): bool;
}
