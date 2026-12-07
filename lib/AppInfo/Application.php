<?php

declare(strict_types=1);

namespace OCA\MfaProvider\AppInfo;

use OCP\AppFramework\App;
use OCP\AppFramework\Bootstrap\IBootstrap;
use OCP\AppFramework\Bootstrap\IRegistrationContext;
use OCP\AppFramework\Bootstrap\IBootContext;

final class Application extends App implements IBootstrap
{
    public const string APP_ID = "mfa_provider";

    public function __construct(array $urlParams = [])
    {
        parent::__construct(self::APP_ID, $urlParams);
    }

    #[\Override]
    public function register(IRegistrationContext $context): void
    {
        $context->registerServiceAlias(\OCA\MfaProvider\Service\IChallengeStore::class, \OCA\MfaProvider\Service\ChallengeStore::class);
        $context->registerServiceAlias(\OCA\MfaProvider\Service\ICodeGenerator::class, \OCA\MfaProvider\Service\CodeGenerator::class);
        $context->registerServiceAlias(\OCA\MfaProvider\Service\ILdapProxy::class, \OCA\MfaProvider\Service\LdapProxy::class);
        $context->registerServiceAlias(\OCA\MfaProvider\Service\IReceiverResolver::class, \OCA\MfaProvider\Service\ReceiverResolver::class);
    }

    #[\Override]
    public function boot(IBootContext $context): void
    {
    }
}
