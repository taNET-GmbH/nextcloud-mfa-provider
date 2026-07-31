<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Settings;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Settings\ISettings;
use OCP\App\IAppManager;
use OCP\AppFramework\Http\TemplateResponse;
use OCP\IConfig;
use OCP\IL10N;

class Admin implements ISettings
{
    public function __construct(
        private IConfig $config,
        private IL10N $l10n,
        private IAppManager $appManager,
    ){ }

    public function getForm(): TemplateResponse
    {
        $ldapAvailable = $this->appManager->isEnabledForUser('user_ldap');

        $params = [
            'ldap_available' => $ldapAvailable,
            'provider_enabled' => $this->config->getAppValue(Application::APP_ID, 'provider_enabled'),
            'sms_over_api_enabled' => $this->config->getAppValue(Application::APP_ID, 'sms_over_api_enabled'),
            'sms_over_mail_enabled' => $this->config->getAppValue(Application::APP_ID, 'sms_over_mail_enabled'),
            'mail_enabled' => $this->config->getAppValue(Application::APP_ID, 'mail_enabled'),
            'token_length' => $this->config->getAppValue(Application::APP_ID, 'token_length'),
            'token_timeout' => $this->config->getAppValue(Application::APP_ID, 'token_timeout'),
            'mail_sender' => $this->config->getAppValue(Application::APP_ID, 'mail_sender'),
            'sms_mail_suffix' => $this->config->getAppValue(Application::APP_ID, 'sms_mail_suffix'),
            'sms_api_host' => $this->config->getAppValue(Application::APP_ID, 'sms_api_host'),
            'sms_api_ignore_ssl' => $this->config->getAppValue(Application::APP_ID, 'sms_api_ignore_ssl'),
            'sms_api_phone' => $this->config->getAppValue(Application::APP_ID, 'sms_api_phone'),
            'sms_api_challenge' => $this->config->getAppValue(Application::APP_ID, 'sms_api_challenge'),
            'ldap_field' => $this->config->getAppValue(Application::APP_ID, 'ldap_field'),
            'ldap_enable' => $this->config->getAppValue(Application::APP_ID, 'ldap_enable'),
        ];
        return new TemplateResponse(Application::APP_ID, "admin/index", $params);
    }

    public function getSection(): string
    {
        return Application::APP_ID;
    }

    public function getPriority(): int
    {
        return 10;
    }
}
