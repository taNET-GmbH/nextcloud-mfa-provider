<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\EmailChannel;
use OCA\MfaProvider\Service\IReceiverResolver;
use OCP\IConfig;
use OCP\IUser;
use OCP\Mail\IMailer;
use OCP\Mail\IMessage;
use PHPUnit\Framework\TestCase;

final class EmailChannelTest extends TestCase {

    private array $configValues = [];
    private IMailer $mailer;
    private IMessage $message;
    private IReceiverResolver $resolver;
    private EmailChannel $channel;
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

        $this->channel = new EmailChannel($this->mailer, $config, $this->resolver);
    }

    public function testName(): void {
        $this->assertSame('mail', $this->channel->getName());
    }

    public function testIsEnabled(): void {
        $this->assertFalse($this->channel->isEnabled());
        $this->configValues['mail_enabled'] = '1';
        $this->assertTrue($this->channel->isEnabled());
        $this->configValues['mail_enabled'] = '0';
        $this->assertFalse($this->channel->isEnabled());
    }

    public function testRefusesWithoutReceiver(): void {
        $this->resolver->method('getEmail')->willReturn('');
        $this->mailer->expects($this->never())->method('send');

        $this->assertFalse($this->channel->send('123456', $this->user));
    }

    public function testSendsCodeToUserEmail(): void {
        $this->resolver->method('getEmail')->willReturn('alice@example.com');
        $this->configValues['mail_sender'] = 'noreply@example.com';

        $this->message->expects($this->once())->method('setFrom')->with(['noreply@example.com' => 'MFA']);
        $this->message->expects($this->once())->method('setTo')->with(['alice@example.com']);
        $this->message->expects($this->once())->method('setPlainBody')->with($this->stringContains('123456'));
        $this->mailer->expects($this->once())->method('send')->with($this->message);

        $this->assertTrue($this->channel->send('123456', $this->user));
    }

    public function testSkipsFromWhenNoSenderConfigured(): void {
        $this->resolver->method('getEmail')->willReturn('alice@example.com');

        $this->message->expects($this->never())->method('setFrom');
        $this->mailer->expects($this->once())->method('send');

        $this->assertTrue($this->channel->send('123456', $this->user));
    }
}
