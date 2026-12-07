<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\IUser;

final class SmsApiChannel implements IChannel {

    private IClient $client;

    public function __construct(
        private IConfig $config,
        private IReceiverResolver $receiverResolver,
        IClientService $clientService
    ) {
        $this->client = $clientService->newClient();
    }

    #[\Override]
    public function getName(): string {
        return 'sms-api';
    }

    #[\Override]
    public function isEnabled(): bool {
        return $this->config->getAppValue(Application::APP_ID, 'sms_over_api_enabled') === '1';
    }

    #[\Override]
    public function send(string $challenge, IUser $user): bool {
        $receiver = $this->receiverResolver->getPhone($user);
        $apiUrl = $this->config->getAppValue(Application::APP_ID, 'sms_api_host');
        $paramPhone = $this->config->getAppValue(Application::APP_ID, 'sms_api_phone');
        $paramMsg = $this->config->getAppValue(Application::APP_ID, 'sms_api_challenge');
        $ignoreCert = (bool)$this->config->getAppValue(Application::APP_ID, 'sms_api_ignore_ssl', '0');

        if ($receiver === '' || $apiUrl === '' || $paramPhone === '' || $paramMsg === '') {
            return false;
        }

        $params = [
            $paramPhone => $receiver,
            $paramMsg   => "Your verification code is: $challenge",
        ];

        $qs  = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $separator = (str_contains($apiUrl, '?') ? '&' : '?');
        $finalUrl = $apiUrl . $separator . $qs;

        $resp = $this->client->get($finalUrl, ['timeout' => 10, 'verify' => !$ignoreCert]);
        $status = $resp->getStatusCode();
        return $status >= 200 && $status < 300;
    }
}
