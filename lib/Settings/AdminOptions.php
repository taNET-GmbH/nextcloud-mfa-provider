<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Settings;

use OCA\MfaProvider\AppInfo\Application;
use OCP\IAppConfig;

final class AdminOptions
{
    public const string TYPE_BOOL = 'bool';
    public const string TYPE_INT = 'int';
    public const string TYPE_STRING = 'string';

    /**
     * Single source of truth for all admin settings: config key => [type, default].
     * The admin form, the save controller, the services and the settings template
     * all go through this list, so a new option only needs an entry here and an
     * input with the same id in templates/admin/index.php.
     *
     * Every key is always read and written with its declared type: IAppConfig
     * locks a key to the type of its first typed write.
     *
     * @var array<string, array{0: string, 1: bool|int|string}>
     */
    public const array OPTIONS = [
        'provider_enabled' => [self::TYPE_BOOL, false],
        'token_length' => [self::TYPE_INT, 6],
        'token_timeout' => [self::TYPE_INT, 120],
        'resend_cooldown' => [self::TYPE_INT, 30],
        'mail_enabled' => [self::TYPE_BOOL, false],
        'mail_sender' => [self::TYPE_STRING, ''],
        'sms_over_api_enabled' => [self::TYPE_BOOL, false],
        'sms_api_host' => [self::TYPE_STRING, ''],
        'sms_api_phone' => [self::TYPE_STRING, ''],
        'sms_api_challenge' => [self::TYPE_STRING, ''],
        'sms_api_ignore_ssl' => [self::TYPE_BOOL, false],
        'sms_over_mail_enabled' => [self::TYPE_BOOL, false],
        'sms_mail_suffix' => [self::TYPE_STRING, ''],
        'ldap_enable' => [self::TYPE_BOOL, false],
        'ldap_field' => [self::TYPE_STRING, 'otherMobile'],
    ];

    public static function getBool(IAppConfig $config, string $key): bool
    {
        return $config->getValueBool(Application::APP_ID, $key, (bool)self::option($key, self::TYPE_BOOL));
    }

    /**
     * All int options are positive (lengths, timeouts); 0 or negative values,
     * e.g. saved from an empty form field, fall back to the default.
     */
    public static function getInt(IAppConfig $config, string $key): int
    {
        $default = (int)self::option($key, self::TYPE_INT);
        $value = $config->getValueInt(Application::APP_ID, $key, $default);
        return $value < 1 ? $default : $value;
    }

    public static function getString(IAppConfig $config, string $key): string
    {
        return $config->getValueString(Application::APP_ID, $key, (string)self::option($key, self::TYPE_STRING));
    }

    /**
     * Read any option with its declared type, e.g. for the admin form.
     */
    public static function read(IAppConfig $config, string $key): bool|int|string
    {
        return match (self::type($key)) {
            self::TYPE_BOOL => self::getBool($config, $key),
            self::TYPE_INT => self::getInt($config, $key),
            default => self::getString($config, $key),
        };
    }

    /**
     * Normalize a raw (request) value and store it with the option's declared type.
     */
    public static function write(IAppConfig $config, string $key, mixed $value): void
    {
        $type = self::type($key);
        $normalized = self::normalize($type, $value);
        match ($type) {
            self::TYPE_BOOL => $config->setValueBool(Application::APP_ID, $key, (bool)$normalized),
            self::TYPE_INT => $config->setValueInt(Application::APP_ID, $key, (int)$normalized),
            default => $config->setValueString(Application::APP_ID, $key, (string)$normalized),
        };
    }

    public static function normalize(string $type, mixed $value): bool|int|string
    {
        return match ($type) {
            self::TYPE_BOOL => $value === '1' || $value === true || $value === 1,
            self::TYPE_INT => (int)(is_string($value) ? trim($value) : $value),
            default => trim((string)$value),
        };
    }

    public static function type(string $key): string
    {
        if (!isset(self::OPTIONS[$key])) {
            throw new \InvalidArgumentException("Unknown option '$key'");
        }
        return self::OPTIONS[$key][0];
    }

    private static function option(string $key, string $expectedType): bool|int|string
    {
        $type = self::type($key);
        if ($type !== $expectedType) {
            throw new \InvalidArgumentException("Option '$key' is of type $type, not $expectedType");
        }
        return self::OPTIONS[$key][1];
    }
}
