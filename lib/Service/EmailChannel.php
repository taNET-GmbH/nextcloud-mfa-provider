<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;

final class EmailChannel implements IChannel {
    public function __construct(private \OCP\Mail\IMailer $mailer, private IConfig $config) {}

    public function send(string $challenge, string $receiver): bool {
        $from = $this->config->getAppValue(Application::APP_ID, 'mail_sender');
        
        $msg = $this->mailer->createMessage();
        $msg->setFrom([$from => 'MFA'])->setTo([$receiver])->setSubject('Ihr MFA-Code')->setPlainBody("Code: $token");
        $this->mailer->send($msg);
        return true;
    }
}
