<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

use OCA\MfaProvider\AppInfo\Application;
use OCP\Mail\IMailer;
use OCP\IConfig;

final class SmsMailChannel implements IChannel {

    public function __construct(
        private IMailer $mailer,
        private IConfig $config
    ) {}

    public function send(string $challenge, string $receiver): bool {
        $suffix = $this->config->getAppValue(Application::APP_ID, 'sms_mail_suffix');
        $to = $receiver.$suffix;
        $msg = $this->mailer->createMessage();
        $msg->setTo([$to])->setSubject('MFA')->setPlainBody("Code: $challenge");
        $this->mailer->send($msg);
        return true;
    }
}
