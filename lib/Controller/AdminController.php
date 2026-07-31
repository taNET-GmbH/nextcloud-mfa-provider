<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Controller;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Settings\Admin as AdminSettings;
use OCA\MfaProvider\Settings\AdminOptions;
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
    public function save(): JSONResponse {
        foreach (AdminOptions::OPTIONS as $key => $type) {
            $value = $this->request->getParam($key);
            if ($value === null) {
                continue;
            }
            $this->config->setAppValue(Application::APP_ID, $key, AdminOptions::normalize($type, $value));
        }
        return new JSONResponse(["status" => "ok"]);
    }

    public function index(): JSONResponse
    {
        return new JSONResponse(["status" => "ok"]);
    }
}
