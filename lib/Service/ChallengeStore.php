<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;
use OCP\ICache;
use OCP\ICacheFactory;
use OCP\IUser;


final class ChallengeStore implements IChallengeStore {

    private ICache $cache;

    public function __construct(ICacheFactory $cacheFactory) {
        $this->cache = $cacheFactory->createDistributed(Application::APP_ID);
    }

    public function storeChallenge(IUser $user, string $challenge, int $ttlSeconds = 60): void {
        $this->cache->set($this->key($user), $challenge, $ttlSeconds);
    }

    public function validateChallenge(IUser $user, string $challenge): bool {
        $challenge = trim($challenge);
        if ($challenge === '') {
            return false;
        }
        $key = $this->key($user);
        $cached = $this->cache->get($key);
        if (!is_string($cached) || $cached === '') {
            return false;
        }
        $ok = hash_equals($cached, $challenge);
        if ($ok) {
            $this->cache->remove($key);
        }
        return $ok;
    }

    public function clearChallenge(IUser $user): void {
        $this->cache->remove($this->key($user));
    }

    private function key(IUser $user): string {
        return 'mfa_challenge_' . $user->getUID();
    }
}
