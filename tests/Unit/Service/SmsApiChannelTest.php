<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\IReceiverResolver;
use OCA\MfaProvider\Service\SmsApiChannel;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\Http\Client\IResponse;
use OCP\IConfig;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

final class SmsApiChannelTest extends TestCase {

    private array $configValues = [];
    private IClient $client;
    private IReceiverResolver $resolver;
    private SmsApiChannel $channel;
    private IUser $user;
    private ?string $requestedUrl = null;
    private ?array $requestedOptions = null;
    private int $responseStatus = 200;

    protected function setUp(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')->willReturnCallback(
            fn (string $app, string $key, string $default = '') => $this->configValues[$key] ?? $default
        );

        $this->client = $this->createMock(IClient::class);
        $this->client->method('get')->willReturnCallback(function (string $url, array $options) {
            $this->requestedUrl = $url;
            $this->requestedOptions = $options;
            $response = $this->createMock(IResponse::class);
            $response->method('getStatusCode')->willReturn($this->responseStatus);
            return $response;
        });

        $clientService = $this->createMock(IClientService::class);
        $clientService->method('newClient')->willReturn($this->client);

        $this->resolver = $this->createMock(IReceiverResolver::class);
        $this->user = $this->createMock(IUser::class);

        $this->channel = new SmsApiChannel($config, $this->resolver, $clientService);
    }

    private function configureGateway(): void {
        $this->configValues['sms_api_host'] = 'https://gateway.example.com/send';
        $this->configValues['sms_api_phone'] = 'phone';
        $this->configValues['sms_api_challenge'] = 'message';
    }

    public function testName(): void {
        $this->assertSame('sms-api', $this->channel->getName());
    }

    public function testIsEnabled(): void {
        $this->assertFalse($this->channel->isEnabled());
        $this->configValues['sms_over_api_enabled'] = '1';
        $this->assertTrue($this->channel->isEnabled());
    }

    public function testRefusesWithoutPhone(): void {
        $this->configureGateway();
        $this->resolver->method('getPhone')->willReturn('');
        $this->client->expects($this->never())->method('get');

        $this->assertFalse($this->channel->send('123456', $this->user));
    }

    public function testRefusesWithIncompleteConfiguration(): void {
        $this->resolver->method('getPhone')->willReturn('+41791234567');
        $this->client->expects($this->never())->method('get');

        $this->assertFalse($this->channel->send('123456', $this->user));
    }

    public function testCallsGatewayWithEncodedParameters(): void {
        $this->configureGateway();
        $this->resolver->method('getPhone')->willReturn('+41791234567');

        $this->assertTrue($this->channel->send('123456', $this->user));
        $this->assertSame(
            'https://gateway.example.com/send?phone=%2B41791234567&message=Your%20verification%20code%20is%3A%20123456',
            $this->requestedUrl
        );
        $this->assertTrue($this->requestedOptions['verify']);
    }

    public function testAppendsToExistingQueryString(): void {
        $this->configureGateway();
        $this->configValues['sms_api_host'] = 'https://gateway.example.com/send?apikey=secret';
        $this->resolver->method('getPhone')->willReturn('+41791234567');

        $this->assertTrue($this->channel->send('123456', $this->user));
        $this->assertStringStartsWith('https://gateway.example.com/send?apikey=secret&phone=', $this->requestedUrl);
    }

    public function testDisablesCertificateCheckWhenConfigured(): void {
        $this->configureGateway();
        $this->configValues['sms_api_ignore_ssl'] = '1';
        $this->resolver->method('getPhone')->willReturn('+41791234567');

        $this->assertTrue($this->channel->send('123456', $this->user));
        $this->assertFalse($this->requestedOptions['verify']);
    }

    public function testReturnsFalseOnErrorStatus(): void {
        $this->configureGateway();
        $this->resolver->method('getPhone')->willReturn('+41791234567');
        $this->responseStatus = 500;

        $this->assertFalse($this->channel->send('123456', $this->user));
    }
}
