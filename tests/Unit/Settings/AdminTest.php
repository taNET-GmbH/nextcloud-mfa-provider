<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Settings;

use OCA\MfaProvider\Settings\Admin;
use OCA\MfaProvider\Tests\Fakes\AppConfigStub;
use OCP\App\IAppManager;
use OCP\IL10N;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Fakes/template_functions.php';

final class AdminTest extends TestCase {

    use AppConfigStub;

    private array $configValues = [];

    private function renderForm(bool $ldapAvailable = true): string {
        $appManager = $this->createMock(IAppManager::class);
        $appManager->method('isEnabledForUser')->with('user_ldap')->willReturn($ldapAvailable);

        $admin = new Admin($this->createAppConfigStub(), $this->createMock(IL10N::class), $appManager);
        $response = $admin->getForm();
        $this->assertSame('admin/index', $response->getTemplateName());

        $_ = $response->getParams();
        ob_start();
        try {
            include __DIR__ . '/../../../templates/admin/index.php';
        } finally {
            $html = (string)ob_get_clean();
        }
        return $html;
    }

    private function inputValue(string $html, string $id): ?string {
        return preg_match('/<input id="' . preg_quote($id, '/') . '"[^>]*\svalue="([^"]*)"/', $html, $m) === 1
            ? html_entity_decode($m[1], ENT_QUOTES)
            : null;
    }

    private function isChecked(string $html, string $id): bool {
        return preg_match('/<input id="' . preg_quote($id, '/') . '"[^>]*\schecked\b/', $html) === 1;
    }

    public function testFreshInstallShowsTheDefaultsTheProviderUses(): void {
        $html = $this->renderForm();

        $this->assertSame('6', $this->inputValue($html, 'token_length'));
        $this->assertSame('120', $this->inputValue($html, 'token_timeout'));
        $this->assertSame('30', $this->inputValue($html, 'resend_cooldown'));
        $this->assertSame('otherMobile', $this->inputValue($html, 'ldap_field'));
        $this->assertSame('', $this->inputValue($html, 'mail_sender'));
        $this->assertFalse($this->isChecked($html, 'provider_enabled'));
        $this->assertFalse($this->isChecked($html, 'mail_enabled'));
    }

    public function testZeroSavedFromEmptyFieldShowsDefault(): void {
        // 1.x showed empty number fields on a fresh install; saving them stored '0'.
        $this->configValues = ['token_length' => '0', 'token_timeout' => '0'];
        $html = $this->renderForm();

        $this->assertSame('6', $this->inputValue($html, 'token_length'));
        $this->assertSame('120', $this->inputValue($html, 'token_timeout'));
    }

    public function testShowsStoredValues(): void {
        // Mix of untyped values (as stored by 1.x) and typed values (as stored by 2.x).
        $this->configValues = [
            'provider_enabled' => '1',
            'mail_enabled' => true,
            'token_timeout' => 300,
            'mail_sender' => 'mfa@example.com',
            'ldap_field' => 'mobile',
        ];
        $html = $this->renderForm();

        $this->assertTrue($this->isChecked($html, 'provider_enabled'));
        $this->assertTrue($this->isChecked($html, 'mail_enabled'));
        $this->assertSame('300', $this->inputValue($html, 'token_timeout'));
        $this->assertSame('mfa@example.com', $this->inputValue($html, 'mail_sender'));
        $this->assertSame('mobile', $this->inputValue($html, 'ldap_field'));
    }

    public function testEscapesValues(): void {
        $this->configValues['sms_api_host'] = 'https://gw/?a=1&b="x"';
        $html = $this->renderForm();

        $this->assertStringContainsString('value="https://gw/?a=1&amp;b=&quot;x&quot;"', $html);
    }
}
