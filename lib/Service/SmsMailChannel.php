<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\Settings\AdminOptions;
use OCP\Mail\IMailer;
use OCP\IAppConfig;
use OCP\IUser;

final class SmsMailChannel implements IChannel {

    public function __construct(
        private IMailer $mailer,
        private IAppConfig $config,
        private IReceiverResolver $receiverResolver
    ) {}

    #[\Override]
    public function getName(): string {
        return 'sms-mail';
    }

    #[\Override]
    public function isEnabled(): bool {
        return AdminOptions::getBool($this->config, 'sms_over_mail_enabled');
    }

    #[\Override]
    public function send(string $challenge, IUser $user): bool {
        $receiver = $this->receiverResolver->getPhone($user);
        $suffix = AdminOptions::getString($this->config, 'sms_mail_suffix');
        if ($receiver === '' || $suffix === '') {
            return false;
        }

        $from = AdminOptions::getString($this->config, 'mail_sender');
        $to = $receiver.$suffix;
        $msg = $this->mailer->createMessage();
        if ($from !== '') {
            $msg->setFrom([$from => 'MFA']);
        }
        $msg->setTo([$to])->setSubject('MFA')->setPlainBody("Code: $challenge");
        $this->mailer->send($msg);
        return true;
    }
}
