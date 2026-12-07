<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Fakes;

use OCP\IAppConfig;

/**
 * Builds an IAppConfig mock backed by the test's $configValues array.
 *
 * Values may be set as raw strings (like they are stored in the database);
 * the typed getters convert them the same way Nextcloud's AppConfig does.
 * Typed writes are stored back into $configValues.
 *
 * The using test class must declare: private array $configValues = [];
 */
trait AppConfigStub {

    private function createAppConfigStub(): IAppConfig {
        $config = $this->createMock(IAppConfig::class);

        $config->method('getValueBool')->willReturnCallback(
            fn (string $app, string $key, bool $default = false): bool => array_key_exists($key, $this->configValues)
                ? in_array(strtolower((string)$this->configValues[$key]), ['1', 'true', 'yes', 'on'], true)
                : $default
        );
        $config->method('getValueInt')->willReturnCallback(
            fn (string $app, string $key, int $default = 0): int => array_key_exists($key, $this->configValues)
                ? (int)$this->configValues[$key]
                : $default
        );
        $config->method('getValueString')->willReturnCallback(
            fn (string $app, string $key, string $default = ''): string => array_key_exists($key, $this->configValues)
                ? (string)$this->configValues[$key]
                : $default
        );

        foreach (['setValueBool', 'setValueInt', 'setValueString'] as $setter) {
            $config->method($setter)->willReturnCallback(
                function (string $app, string $key, bool|int|string $value): bool {
                    $this->configValues[$key] = $value;
                    return true;
                }
            );
        }

        return $config;
    }
}
