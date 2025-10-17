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
        $from = $this->config->getAppValue(Application::APP_ID, 'mail_sender');
        
        $msg = $this->mailer->createMessage();
        $msg->setFrom([$from => 'MFA'])->setTo([$receiver])->setSubject('Ihr MFA-Code')->setPlainBody("Code: $challenge");
        $this->mailer->send($msg);
        return true;
    }
}
