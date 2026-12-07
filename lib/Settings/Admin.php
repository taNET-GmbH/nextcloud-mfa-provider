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

    #[\Override]
    public function getForm(): TemplateResponse
    {
        $ldapAvailable = $this->appManager->isEnabledForUser('user_ldap');

        $params = [
            'ldap_available' => $ldapAvailable,
        ];
        foreach (array_keys(AdminOptions::OPTIONS) as $key) {
            $params[$key] = $this->config->getAppValue(Application::APP_ID, $key);
        }
        return new TemplateResponse(Application::APP_ID, "admin/index", $params);
    }

    #[\Override]
    public function getSection(): string
    {
        return Application::APP_ID;
    }

    #[\Override]
    public function getPriority(): int
    {
        return 10;
    }
}
