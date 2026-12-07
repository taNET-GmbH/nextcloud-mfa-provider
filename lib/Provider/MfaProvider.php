<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Provider;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Service\IChallengeStore;
use OCA\MfaProvider\Service\ICodeGenerator;
use OCA\MfaProvider\Service\EmailChannel;
use OCA\MfaProvider\Service\IChannel;
use OCA\MfaProvider\Service\SmsApiChannel;
use OCA\MfaProvider\Service\SmsMailChannel;
use Psr\Log\LoggerInterface;
use OCP\Authentication\TwoFactorAuth\IProvider;
use OCP\IUser;
use OCP\Template\ITemplate;
use OCP\Template\ITemplateManager;
use OCP\IConfig;
use OCP\IRequest;

class MfaProvider implements IProvider {

    private const DEFAULT_TOKEN_LENGTH = 6;
    private const DEFAULT_TOKEN_TIMEOUT = 120;
    private const DEFAULT_SEND_COOLDOWN = 30;

    /** @var IChannel[] */
    private array $channels;

    public function __construct(
        private IConfig $config,
        private IRequest $request,
        private ITemplateManager $templateManager,
        private IChallengeStore $challengeStore,
        private ICodeGenerator $codeGenerator,
        private LoggerInterface $logger,
        SmsApiChannel $smsApi,
        SmsMailChannel $smsMail,
        EmailChannel $mail
    ) {
        $this->channels = [$smsApi, $smsMail, $mail];
    }

    #[\Override]
    public function getId(): string {
        return Application::APP_ID;
    }

    #[\Override]
    public function getDisplayName(): string {
        return 'MFA Anbieter';
    }

    #[\Override]
    public function getDescription(): string {
        return 'Ein Multi-Faktor-Anbieter mit SMS- und/oder E-Mail-Token.';
    }

    #[\Override]
    public function isTwoFactorAuthEnabledForUser(IUser $user): bool {
        return $this->config->getAppValue(Application::APP_ID, 'provider_enabled', '0') === '1';
    }

    #[\Override]
    public function getTemplate(IUser $user): ITemplate {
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

        $template = $this->templateManager->getTemplate(Application::APP_ID, 'challenge');
        $template->assign('throttled', $throttled);
        $template->assign('cooldown', $this->getIntOption('resend_cooldown', self::DEFAULT_SEND_COOLDOWN));
        $template->assign('redirectUrl', (string)$this->request->getParam('redirect_url', ''));
        return $template;
    }

    #[\Override]
    public function verifyChallenge(IUser $user, string $challenge): bool {
        return $this->challengeStore->validateChallenge($user, $challenge);
    }

    private function createAndSendChallenge(IUser $user): void {
        $length = $this->getIntOption('token_length', self::DEFAULT_TOKEN_LENGTH);
        $timeout = $this->getIntOption('token_timeout', self::DEFAULT_TOKEN_TIMEOUT);
        $cooldown = $this->getIntOption('resend_cooldown', self::DEFAULT_SEND_COOLDOWN);

        $challenge = $this->codeGenerator->generate($length);
        $this->challengeStore->storeChallenge($user, $challenge, $timeout);
        $this->challengeStore->startSendCooldown($user, $cooldown);

        foreach ($this->channels as $channel) {
            if ($channel->isEnabled()) {
                $this->trySend($channel, $user, $challenge);
            }
        }
    }

    private function trySend(IChannel $channel, IUser $user, string $challenge): void {
        try {
            if (!$channel->send($challenge, $user)) {
                $this->logger->warning('MFA challenge for user {user} was not sent via {channel} (missing receiver or incomplete configuration)', [
                    'user' => $user->getUID(),
                    'channel' => $channel->getName(),
                ]);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Sending MFA challenge for user {user} via {channel} failed: {message}', [
                'user' => $user->getUID(),
                'channel' => $channel->getName(),
                'message' => $e->getMessage(),
                'exception' => $e,
            ]);
        }
    }

    private function getIntOption(string $key, int $default): int {
        $value = (int)$this->config->getAppValue(Application::APP_ID, $key, (string)$default);
        return $value < 1 ? $default : $value;
    }
}
