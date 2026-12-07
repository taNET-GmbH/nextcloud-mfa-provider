<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Settings;

use OCA\MfaProvider\Settings\AdminOptions;
use OCA\MfaProvider\Tests\Fakes\AppConfigStub;
use OCP\IAppConfig;
use PHPUnit\Framework\TestCase;

final class AdminOptionsTest extends TestCase {

    use AppConfigStub;

    private array $configValues = [];
    private IAppConfig $config;

    protected function setUp(): void {
        $this->config = $this->createAppConfigStub();
    }

    public function testNormalizeBool(): void {
        $this->assertTrue(AdminOptions::normalize(AdminOptions::TYPE_BOOL, '1'));
        $this->assertFalse(AdminOptions::normalize(AdminOptions::TYPE_BOOL, '0'));
        $this->assertFalse(AdminOptions::normalize(AdminOptions::TYPE_BOOL, ''));
        $this->assertFalse(AdminOptions::normalize(AdminOptions::TYPE_BOOL, 'true'));
        $this->assertFalse(AdminOptions::normalize(AdminOptions::TYPE_BOOL, 'false'));
        $this->assertTrue(AdminOptions::normalize(AdminOptions::TYPE_BOOL, true));
        $this->assertFalse(AdminOptions::normalize(AdminOptions::TYPE_BOOL, false));
    }

    public function testNormalizeInt(): void {
        $this->assertSame(12, AdminOptions::normalize(AdminOptions::TYPE_INT, '12'));
        $this->assertSame(0, AdminOptions::normalize(AdminOptions::TYPE_INT, 'abc'));
        $this->assertSame(5, AdminOptions::normalize(AdminOptions::TYPE_INT, ' 5 '));
        $this->assertSame(-3, AdminOptions::normalize(AdminOptions::TYPE_INT, '-3'));
    }

    public function testNormalizeString(): void {
        $this->assertSame('hello', AdminOptions::normalize(AdminOptions::TYPE_STRING, ' hello '));
        $this->assertSame('', AdminOptions::normalize(AdminOptions::TYPE_STRING, ''));
    }

    public function testAllOptionsHaveKnownTypesAndMatchingDefaults(): void {
        $validTypes = [
            AdminOptions::TYPE_BOOL => 'boolean',
            AdminOptions::TYPE_INT => 'integer',
            AdminOptions::TYPE_STRING => 'string',
        ];
        foreach (AdminOptions::OPTIONS as $key => [$type, $default]) {
            $this->assertArrayHasKey($type, $validTypes, "Option '$key' has unknown type '$type'");
            $this->assertSame($validTypes[$type], gettype($default), "Default of option '$key' does not match its type");
        }
    }

    public function testUnsetOptionsReturnDefaults(): void {
        $this->assertFalse(AdminOptions::read($this->config, 'provider_enabled'));
        $this->assertSame(120, AdminOptions::read($this->config, 'token_timeout'));
        $this->assertSame('otherMobile', AdminOptions::read($this->config, 'ldap_field'));
        $this->assertSame('', AdminOptions::read($this->config, 'mail_sender'));
    }

    public function testReadsValuesStoredByPreviousVersions(): void {
        // Up to 1.0.0 everything was stored as untyped strings via IConfig.
        $this->configValues = ['mail_enabled' => '1', 'token_length' => '8', 'sms_api_host' => 'https://gw'];

        $this->assertTrue(AdminOptions::getBool($this->config, 'mail_enabled'));
        $this->assertSame(8, AdminOptions::getInt($this->config, 'token_length'));
        $this->assertSame('https://gw', AdminOptions::getString($this->config, 'sms_api_host'));
    }

    public function testWriteStoresNormalizedTypedValues(): void {
        $this->config->expects($this->once())->method('setValueBool')->with('mfa_provider', 'mail_enabled', true);
        $this->config->expects($this->once())->method('setValueInt')->with('mfa_provider', 'token_length', 8);
        $this->config->expects($this->once())->method('setValueString')->with('mfa_provider', 'mail_sender', 'mfa@example.com');

        AdminOptions::write($this->config, 'mail_enabled', '1');
        AdminOptions::write($this->config, 'token_length', ' 8 ');
        AdminOptions::write($this->config, 'mail_sender', ' mfa@example.com ');
    }

    public function testRejectsUnknownOption(): void {
        $this->expectException(\InvalidArgumentException::class);
        AdminOptions::read($this->config, 'does_not_exist');
    }

    public function testRejectsReadWithWrongType(): void {
        $this->expectException(\InvalidArgumentException::class);
        AdminOptions::getString($this->config, 'mail_enabled');
    }
}
