<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\Settings\AdminOptions;
use OCP\Mail\IMailer;
use OCP\IAppConfig;
use OCP\IUser;

final class EmailChannel implements IChannel {

    public function __construct(
        private IMailer $mailer,
        private IAppConfig $config,
        private IReceiverResolver $receiverResolver
    ) {}

    #[\Override]
    public function getName(): string {
        return 'mail';
    }

    #[\Override]
    public function isEnabled(): bool {
        return AdminOptions::getBool($this->config, 'mail_enabled');
    }

    #[\Override]
    public function send(string $challenge, IUser $user): bool {
        $receiver = $this->receiverResolver->getEmail($user);
        if ($receiver === '') {
            return false;
        }

        $from = AdminOptions::getString($this->config, 'mail_sender');

        $msg = $this->mailer->createMessage();
        if ($from !== '') {
            $msg->setFrom([$from => 'MFA']);
        }
        $msg->setTo([$receiver])->setSubject('Ihr MFA-Code')->setPlainBody("Code: $challenge");
        $this->mailer->send($msg);
        return true;
    }
}
