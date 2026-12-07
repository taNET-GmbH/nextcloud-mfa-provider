<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\Settings\AdminOptions;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\IAppConfig;
use OCP\IUser;

final class SmsApiChannel implements IChannel {

    private IClient $client;

    public function __construct(
        private IAppConfig $config,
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
        return AdminOptions::getBool($this->config, 'sms_over_api_enabled');
    }

    #[\Override]
    public function send(string $challenge, IUser $user): bool {
        $receiver = $this->receiverResolver->getPhone($user);
        $apiUrl = AdminOptions::getString($this->config, 'sms_api_host');
        $paramPhone = AdminOptions::getString($this->config, 'sms_api_phone');
        $paramMsg = AdminOptions::getString($this->config, 'sms_api_challenge');
        $ignoreCert = AdminOptions::getBool($this->config, 'sms_api_ignore_ssl');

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
