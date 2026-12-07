<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Provider;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Provider\MfaProvider;
use OCA\MfaProvider\Service\EmailChannel;
use OCA\MfaProvider\Service\IChallengeStore;
use OCA\MfaProvider\Service\ICodeGenerator;
use OCA\MfaProvider\Service\IReceiverResolver;
use OCA\MfaProvider\Service\SmsApiChannel;
use OCA\MfaProvider\Service\SmsMailChannel;
use OCP\Http\Client\IClient;
use OCP\Http\Client\IClientService;
use OCP\IConfig;
use OCP\IRequest;
use OCP\IUser;
use OCP\Mail\IMailer;
use OCP\Template\ITemplate;
use OCP\Template\ITemplateManager;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;

final class MfaProviderTest extends TestCase {

    private array $configValues = [];
    private IChallengeStore $challengeStore;
    private ITemplateManager $templateManager;
    private MfaProvider $provider;
    private IUser $user;

    protected function setUp(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')->willReturnCallback(
            fn (string $app, string $key, string $default = '') => $this->configValues[$key] ?? $default
        );

        $this->challengeStore = $this->createMock(IChallengeStore::class);
        $this->templateManager = $this->createMock(ITemplateManager::class);

        $resolver = $this->createMock(IReceiverResolver::class);
        $mailer = $this->createMock(IMailer::class);
        $clientService = $this->createMock(IClientService::class);
        $clientService->method('newClient')->willReturn($this->createMock(IClient::class));

        $this->provider = new MfaProvider(
            $config,
            $this->createMock(IRequest::class),
            $this->templateManager,
            $this->challengeStore,
            $this->createMock(ICodeGenerator::class),
            $this->createMock(LoggerInterface::class),
            new SmsApiChannel($config, $resolver, $clientService),
            new SmsMailChannel($mailer, $config, $resolver),
            new EmailChannel($mailer, $config, $resolver)
        );

        $this->user = $this->createMock(IUser::class);
        $this->user->method('getUID')->willReturn('alice');
    }

    public function testId(): void {
        $this->assertSame(Application::APP_ID, $this->provider->getId());
    }

    public function testDisabledByDefault(): void {
        $this->assertFalse($this->provider->isTwoFactorAuthEnabledForUser($this->user));
    }

    public function testEnabledWhenConfigured(): void {
        $this->configValues['provider_enabled'] = '1';
        $this->assertTrue($this->provider->isTwoFactorAuthEnabledForUser($this->user));
    }

    public function testVerifyChallengeDelegatesToStore(): void {
        $this->challengeStore->expects($this->exactly(2))
            ->method('validateChallenge')
            ->with($this->user, '123456')
            ->willReturnOnConsecutiveCalls(true, false);

        $this->assertTrue($this->provider->verifyChallenge($this->user, '123456'));
        $this->assertFalse($this->provider->verifyChallenge($this->user, '123456'));
    }

    public function testGetTemplateRendersChallengeTemplate(): void {
        $this->challengeStore->method('hasChallenge')->willReturn(true);

        $assigned = [];
        $template = $this->createMock(ITemplate::class);
        $template->method('assign')->willReturnCallback(
            function (string $key, mixed $value) use (&$assigned): void {
                $assigned[$key] = $value;
            }
        );
        $this->templateManager->expects($this->once())
            ->method('getTemplate')
            ->with(Application::APP_ID, 'challenge')
            ->willReturn($template);

        $this->assertSame($template, $this->provider->getTemplate($this->user));
        $this->assertFalse($assigned['throttled']);
        $this->assertSame(30, $assigned['cooldown']);
        $this->assertSame('', $assigned['redirectUrl']);
    }
}
