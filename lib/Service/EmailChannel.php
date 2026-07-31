<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Mail\IMailer;
use OCP\IConfig;

final class EmailChannel implements IChannel {

    public function __construct(
        private IMailer $mailer,
        private IConfig $config
    ) {}

    public function send(string $challenge, string $receiver): bool {
        if ($receiver === '') {
            return false;
        }

        $from = $this->config->getAppValue(Application::APP_ID, 'mail_sender');

        $msg = $this->mailer->createMessage();
        if ($from !== '') {
            $msg->setFrom([$from => 'MFA']);
        }
        $msg->setTo([$receiver])->setSubject('Ihr MFA-Code')->setPlainBody("Code: $challenge");
        $this->mailer->send($msg);
        return true;
    }
}
