<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Fakes;

use OCP\ICache;

final class InMemoryCache implements ICache {

    private array $data = [];

    public function get($key) {
        return $this->data[$key] ?? null;
    }

    public function set($key, $value, $ttl = 0) {
        $this->data[$key] = $value;
        return true;
    }

    public function hasKey($key) {
        return array_key_exists($key, $this->data);
    }

    public function remove($key) {
        unset($this->data[$key]);
        return true;
    }

    public function clear($prefix = '') {
        foreach (array_keys($this->data) as $key) {
            if (str_starts_with((string)$key, $prefix)) {
                unset($this->data[$key]);
            }
        }
        return true;
    }

    public static function isAvailable(): bool {
        return true;
    }
}
