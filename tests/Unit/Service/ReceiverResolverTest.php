<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\ILdapProxy;
use OCA\MfaProvider\Service\ReceiverResolver;
use OCP\Accounts\IAccount;
use OCP\Accounts\IAccountManager;
use OCP\Accounts\IAccountProperty;
use OCP\IConfig;
use OCP\IUser;
use PHPUnit\Framework\TestCase;

final class ReceiverResolverTest extends TestCase {

    private array $configValues = [];
    private array $accountProperties = [];
    private IConfig $config;
    private IAccountManager $accountManager;
    private ILdapProxy $ldapProxy;
    private ReceiverResolver $resolver;
    private IUser $user;

    protected function setUp(): void {
        $this->config = $this->createMock(IConfig::class);
        $this->config->method('getAppValue')->willReturnCallback(
            fn (string $app, string $key, string $default = '') => $this->configValues[$key] ?? $default
        );

        $this->user = $this->createMock(IUser::class);
        $this->user->method('getUID')->willReturn('alice');

        $account = $this->createMock(IAccount::class);
        $account->method('getProperty')->willReturnCallback(function (string $property) {
            $accountProperty = $this->createMock(IAccountProperty::class);
            $accountProperty->method('getValue')->willReturn($this->accountProperties[$property] ?? '');
            return $accountProperty;
        });

        $this->accountManager = $this->createMock(IAccountManager::class);
        $this->accountManager->method('getAccount')->willReturn($account);

        $this->ldapProxy = $this->createMock(ILdapProxy::class);

        $this->resolver = new ReceiverResolver($this->config, $this->accountManager, $this->ldapProxy);
    }

    public function testPhoneComesFromAccountWhenLdapDisabled(): void {
        $this->accountProperties[IAccountManager::PROPERTY_PHONE] = '+41791234567';
        $this->ldapProxy->expects($this->never())->method('getAttribute');

        $this->assertSame('+41791234567', $this->resolver->getPhone($this->user));
    }

    public function testPhoneComesFromLdapWhenEnabled(): void {
        $this->configValues['ldap_enable'] = '1';
        $this->configValues['ldap_field'] = 'otherMobile';
        $this->accountProperties[IAccountManager::PROPERTY_PHONE] = '+41790000000';

        $this->ldapProxy->expects($this->once())
            ->method('getAttribute')
            ->with($this->user, 'otherMobile')
            ->willReturn('+41791111111');

        $this->assertSame('+41791111111', $this->resolver->getPhone($this->user));
    }

    public function testLdapResultIsNotReplacedByAccountPhoneWhenEmpty(): void {
        $this->configValues['ldap_enable'] = '1';
        $this->configValues['ldap_field'] = 'otherMobile';
        $this->accountProperties[IAccountManager::PROPERTY_PHONE] = '+41790000000';
        $this->ldapProxy->method('getAttribute')->willReturn('');

        $this->assertSame('', $this->resolver->getPhone($this->user));
    }

    public function testEmailComesFromAccount(): void {
        $this->accountProperties[IAccountManager::PROPERTY_EMAIL] = 'alice@example.com';

        $this->assertSame('alice@example.com', $this->resolver->getEmail($this->user));
    }
}
