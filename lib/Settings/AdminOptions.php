<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Settings;

final class AdminOptions
{
    public const TYPE_BOOL = 'bool';
    public const TYPE_INT = 'int';
    public const TYPE_STRING = 'string';

    /**
     * Single source of truth for all admin settings: config key => type.
     * The admin form, the save controller and the settings template all
     * iterate over this list, so a new option only needs an entry here
     * and an input with the same id in templates/admin/index.php.
     */
    public const OPTIONS = [
        'provider_enabled' => self::TYPE_BOOL,
        'token_length' => self::TYPE_INT,
        'token_timeout' => self::TYPE_INT,
        'resend_cooldown' => self::TYPE_INT,
        'mail_enabled' => self::TYPE_BOOL,
        'mail_sender' => self::TYPE_STRING,
        'sms_over_api_enabled' => self::TYPE_BOOL,
        'sms_api_host' => self::TYPE_STRING,
        'sms_api_phone' => self::TYPE_STRING,
        'sms_api_challenge' => self::TYPE_STRING,
        'sms_api_ignore_ssl' => self::TYPE_BOOL,
        'sms_over_mail_enabled' => self::TYPE_BOOL,
        'sms_mail_suffix' => self::TYPE_STRING,
        'ldap_enable' => self::TYPE_BOOL,
        'ldap_field' => self::TYPE_STRING,
    ];

    public static function normalize(string $type, mixed $value): string
    {
        return match ($type) {
            self::TYPE_BOOL => $value === '1' || $value === true || $value === 1 ? '1' : '0',
            self::TYPE_INT => (string)(int)$value,
            default => trim((string)$value),
        };
    }
}
