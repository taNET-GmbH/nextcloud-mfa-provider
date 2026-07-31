<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Provider;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Service\IChallengeStore;
use OCA\MfaProvider\Service\ICodeGenerator;
use OCA\MfaProvider\Service\ILdapProxy;
use OCA\MfaProvider\Service\EmailChannel;
use OCA\MfaProvider\Service\IChannel;
use OCA\MfaProvider\Service\SmsApiChannel;
use OCA\MfaProvider\Service\SmsMailChannel;
use Psr\Log\LoggerInterface;
use OCP\Accounts\IAccountManager;
use OCP\Authentication\TwoFactorAuth\IProvider;
use OCP\IUser;
use OCP\Template;
use OCP\IConfig;
use OCP\IRequest;

class MfaProvider implements IProvider {

    private const DEFAULT_SEND_COOLDOWN = 30;

    public function __construct(
        private IConfig $config,
        private IRequest $request,
        private IChallengeStore $challengeStore,
        private ICodeGenerator $codeGenerator,
        private ILdapProxy $ldapProxy,
        private IAccountManager $accountManager,
        private EmailChannel $mail,
        private SmsApiChannel $smsApi,
        private SmsMailChannel $smsMail,
        private LoggerInterface $logger
    ) {}

    public function getId(): string   {
            return Application::APP_ID;
    }

    public function getDisplayName(): string {
            return 'MFA Anbieter';
    }

    public function getDescription(): string {
            return 'Ein Multi-Faktor-Anbieter mit SMS- und/oder E-Mail-Token.';
    }
    
    public function isTwoFactorAuthEnabledForUser(IUser $user): bool {
        return $this->config->getAppValue(Application::APP_ID, 'provider_enabled', '0') === '1';
    }

    public function getTemplate(IUser $user): Template {
        $resendRequested = $this->request->getParam('resend') === '1';
        $needsSend = $resendRequested || !$this->challengeStore->hasChallenge($user);

        $throttled = false;
        if ($needsSend) {
            if ($this->challengeStore->isSendCooldownActive($user)) {
                $throttled = true;
            } else {
                $this->createAndSendChallenge($user);
            }
        }

        $template = new Template(Application::APP_ID, 'challenge');
        $template->assign('throttled', $throttled);
        $template->assign('cooldown', $this->getSendCooldown());
        $template->assign('redirectUrl', (string)$this->request->getParam('redirect_url', ''));
        return $template;
    }

    private function createAndSendChallenge(IUser $user): void {
        $length = (int)$this->config->getAppValue(Application::APP_ID, 'token_length', '6');
        $timeout = (int)$this->config->getAppValue(Application::APP_ID, 'token_timeout', '120');
        if ($length < 1) {
            $length = 6;
        }
        if ($timeout < 1) {
            $timeout = 120;
        }
        $challenge = $this->codeGenerator->generate($length);
        $this->challengeStore->storeChallenge($user, $challenge, $timeout);
        $this->challengeStore->startSendCooldown($user, $this->getSendCooldown());
        $this->sendChallenge($user, $challenge);
    }

    private function getSendCooldown(): int {
        $cooldown = (int)$this->config->getAppValue(Application::APP_ID, 'resend_cooldown', (string)self::DEFAULT_SEND_COOLDOWN);
        return $cooldown < 1 ? self::DEFAULT_SEND_COOLDOWN : $cooldown;
    }
        
    public function verifyChallenge(IUser $user, string $challenge): bool {
        return $this->challengeStore->validateChallenge($user, $challenge);
    }

    private function sendChallenge(IUser $user, string $challenge): void {
        $smsOverApiEnabled = $this->config->getAppValue(Application::APP_ID, 'sms_over_api_enabled');
        $smsOverMailEnabled = $this->config->getAppValue(Application::APP_ID, 'sms_over_mail_enabled');
        $mailEnabled = $this->config->getAppValue(Application::APP_ID, 'mail_enabled');

        $ldapEnable = $this->config->getAppValue(Application::APP_ID, 'ldap_enable');

        $account = $this->accountManager->getAccount($user);
        $phone = $account->getProperty(IAccountManager::PROPERTY_PHONE)->getValue();
        if($ldapEnable) {
            $ldapField = $this->config->getAppValue(Application::APP_ID, 'ldap_field');
            $phone = $this->ldapProxy->getAttribute($user, $ldapField);
        }
        $mail = $account->getProperty(IAccountManager::PROPERTY_EMAIL)->getValue();

        if($smsOverApiEnabled) {
            $this->trySend($this->smsApi, 'sms-api', $user, $challenge, $phone);
        }

        if($smsOverMailEnabled) {
            $this->trySend($this->smsMail, 'sms-mail', $user, $challenge, $phone);
        }

        if($mailEnabled) {
            $this->trySend($this->mail, 'mail', $user, $challenge, $mail);
        }
    }

    private function trySend(IChannel $channel, string $channelName, IUser $user, string $challenge, string $receiver): void {
        try {
            if (!$channel->send($challenge, $receiver)) {
                $this->logger->warning('MFA challenge for user {user} was not sent via {channel} (missing receiver or incomplete configuration)', [
                    'user' => $user->getUID(),
                    'channel' => $channelName,
                ]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Sending MFA challenge for user {user} via {channel} failed: {message}', [
                'user' => $user->getUID(),
                'channel' => $channelName,
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
        }
    }
}
