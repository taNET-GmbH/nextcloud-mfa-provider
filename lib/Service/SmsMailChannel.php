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
        if ($receiver === '' || $suffix === '') {
            return false;
        }

        $from = $this->config->getAppValue(Application::APP_ID, 'mail_sender');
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
