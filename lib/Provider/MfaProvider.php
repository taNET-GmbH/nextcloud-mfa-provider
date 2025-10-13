<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Provider;

use OCA\MfaProvider\AppInfo\Application;
use OCA\MfaProvider\Service\IChallengeStore;
use OCP\Authentication\TwoFactorAuth\IProvider;
use OCP\IUser;
use OCP\Template;

class MfaProvider implements IProvider {
    
    public function __construct(
        private IChallengeStore $challengeStore
    ) {}

    public function getId() : string   {
            return Application::APP_ID;
    }

    public function getDisplayName() : string {
            return 'MFA Anbieter';
    }

    public function getDescription() :string {
            return 'Ein Multi-Faktor-Anbieter mit SMS- und/oder E-Mail-Token.';
    }
    
    public function isTwoFactorAuthEnabledForUser(IUser $user): bool {
        return true;
    }

    public function getTemplate(IUser $user) : Template {    
        $token = (string)random_int(100000, 999999);
        $this->challengeStore->storeChallenge($user, $token, 300);
        return new Template(Application::APP_ID, 'challenge');
    }
        
    public function verifyChallenge(IUser $user, string $challenge) : bool {
        return $this->challengeStore->validateChallenge($user, $challenge);
    }
}
