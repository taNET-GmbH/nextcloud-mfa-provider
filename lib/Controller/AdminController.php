<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Controller;

use OCA\MfaProvider\Settings\AdminOptions;
use OCP\AppFramework\Controller;
use OCP\AppFramework\Http\JSONResponse;
use OCP\IRequest;
use OCP\IAppConfig;

final class AdminController extends Controller
{
    private IAppConfig $config;

    public function __construct(
        string $appName,
        IRequest $request,
        IAppConfig $config
    ) {
        parent::__construct($appName, $request);
        $this->config = $config;
    }

    // Admin-only: AppFramework requires admin rights unless #[NoAdminRequired] is set.
    public function save(): JSONResponse {
        foreach (array_keys(AdminOptions::OPTIONS) as $key) {
            $value = $this->request->getParam($key);
            if ($value === null) {
                continue;
            }
            AdminOptions::write($this->config, $key, $value);
        }
        return new JSONResponse(["status" => "ok"]);
    }

    public function index(): JSONResponse
    {
        return new JSONResponse(["status" => "ok"]);
    }
}
