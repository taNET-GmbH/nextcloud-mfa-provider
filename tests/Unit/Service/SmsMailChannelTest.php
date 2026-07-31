<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\IReceiverResolver;
use OCA\MfaProvider\Service\SmsMailChannel;
use OCP\IConfig;
use OCP\IUser;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;

final class SmsMailChannelTest extends TestCase {

    private array $configValues = [];
    private IMailer $mailer;
    private IMessage $message;
    private IReceiverResolver $resolver;
    private SmsMailChannel $channel;
    private IUser $user;

    protected function setUp(): void {
        $config = $this->createMock(IConfig::class);
        $config->method('getAppValue')->willReturnCallback(
            fn (string $app, string $key, string $default = '') => $this->configValues[$key] ?? $default
        );

        $this->message = $this->createMock(IMessage::class);
        foreach (['setFrom', 'setTo', 'setSubject', 'setPlainBody'] as $method) {
            $this->message->method($method)->willReturnSelf();
        }

        $this->mailer = $this->createMock(IMailer::class);
        $this->mailer->method('createMessage')->willReturn($this->message);

        $this->resolver = $this->createMock(IReceiverResolver::class);
        $this->user = $this->createMock(IUser::class);

        $this->channel = new SmsMailChannel($this->mailer, $config, $this->resolver);
    }

    public function testName(): void {
        $this->assertSame('sms-mail', $this->channel->getName());
    }

    public function testIsEnabled(): void {
        $this->assertFalse($this->channel->isEnabled());
        $this->configValues['sms_over_mail_enabled'] = '1';
        $this->assertTrue($this->channel->isEnabled());
    }

    public function testRefusesWithoutPhone(): void {
        $this->resolver->method('getPhone')->willReturn('');
        $this->configValues['sms_mail_suffix'] = '@sms.example.com';
        $this->mailer->expects($this->never())->method('send');

        $this->assertFalse($this->channel->send('123456', $this->user));
    }

    public function testRefusesWithoutSuffix(): void {
        $this->resolver->method('getPhone')->willReturn('+41791234567');
        $this->mailer->expects($this->never())->method('send');

        $this->assertFalse($this->channel->send('123456', $this->user));
    }

    public function testSendsCodeToGatewayAddress(): void {
        $this->resolver->method('getPhone')->willReturn('+41791234567');
        $this->configValues['sms_mail_suffix'] = '@sms.example.com';

        $this->message->expects($this->once())->method('setTo')->with(['+41791234567@sms.example.com']);
        $this->message->expects($this->once())->method('setPlainBody')->with($this->stringContains('123456'));
        $this->mailer->expects($this->once())->method('send')->with($this->message);

        $this->assertTrue($this->channel->send('123456', $this->user));
    }

    public function testUsesConfiguredSender(): void {
        $this->resolver->method('getPhone')->willReturn('+41791234567');
        $this->configValues['sms_mail_suffix'] = '@sms.example.com';
        $this->configValues['mail_sender'] = 'mfa@example.com';

        $this->message->expects($this->once())->method('setFrom')->with(['mfa@example.com' => 'MFA']);

        $this->assertTrue($this->channel->send('123456', $this->user));
    }
}
