<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Controller;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Settings\Admin as AdminSettings;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\AppFramework\Http\Attribute\AuthorizedAdminSetting;
use OCP\IRequest;
use OCP\IConfig;

class AdminController extends Controller
{
    private IConfig $config;

    public function __construct(
        string $appName,
        IRequest $request,
        IConfig $config
    ) {
        parent::__construct($appName, $request);
        $this->config = $config;
    }

    #[AuthorizedAdminSetting(settings: AdminSettings::class)]
    public function save(
        bool $provider_enabled,
        bool $sms_over_api_enabled, bool $sms_over_mail_enabled, bool $mail_enabled,
        int $token_length, int $token_timeout,
        string $mail_sender, string $sms_mail_suffix,
        string $sms_api_host, bool $sms_api_ignore_ssl,
        string $sms_api_phone, string $sms_api_challenge,
        string $ldap_field, bool $ldap_enabled,
    ): JSONResponse {
        $this->config->setAppValue(Application::APP_ID, "provider_enabled", $provider_enabled);
        $this->config->setAppValue(Application::APP_ID, "sms_over_api_enabled", $sms_over_api_enabled);
        $this->config->setAppValue(Application::APP_ID, "sms_over_mail_enabled", $sms_over_mail_enabled);
        $this->config->setAppValue(Application::APP_ID, "mail_enabled", $mail_enabled);
        $this->config->setAppValue(Application::APP_ID, "token_length", $token_length);
        $this->config->setAppValue(Application::APP_ID, "token_timeout", $token_timeout);
        $this->config->setAppValue(Application::APP_ID, "mail_sender", $mail_sender);
        $this->config->setAppValue(Application::APP_ID, "sms_mail_suffix", $sms_mail_suffix);
        $this->config->setAppValue(Application::APP_ID, "sms_api_host", $sms_api_host);
        $this->config->setAppValue(Application::APP_ID, "sms_api_ignore_ssl", $sms_api_ignore_ssl);
        $this->config->setAppValue(Application::APP_ID, "sms_api_phone", $sms_api_phone);
        $this->config->setAppValue(Application::APP_ID, "sms_api_challenge", $sms_api_challenge);
        $this->config->setAppValue(Application::APP_ID, "ldap_field", $ldap_field);
        $this->config->setAppValue(Application::APP_ID, "ldap_enable", $ldap_enabled);
        return new JSONResponse(["status" => "ok"]);
    }

    public function index(): JSONResponse
    {
        return new JSONResponse(["status" => "ok"]);
    }
}
