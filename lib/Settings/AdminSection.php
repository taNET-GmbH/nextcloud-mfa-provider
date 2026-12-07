<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Settings;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Settings\IIconSection;
use OCP\IL10N;
use OCP\IURLGenerator;

final class AdminSection implements IIconSection
{
    private IL10N $l10n;
    private IURLGenerator $url;

    public function __construct(IL10N $l10n, IURLGenerator $url)
    {
        $this->l10n = $l10n;
        $this->url = $url;
    }

    #[\Override]
    public function getID(): string
    {
        return Application::APP_ID;
    }

    #[\Override]
    public function getName(): string
    {
        return "MFA Provider";
    }

    #[\Override]
    public function getPriority(): int
    {
        return 50;
    }

    #[\Override]
    public function getIcon(): string
    {
        return $this->url->imagePath("core", "actions/settings-dark.svg");
    }
}
