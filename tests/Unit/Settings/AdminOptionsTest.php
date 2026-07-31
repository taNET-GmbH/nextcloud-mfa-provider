<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Settings;

use OCA\MfaProvider\Settings\AdminOptions;
use PHPUnit\Framework\TestCase;

final class AdminOptionsTest extends TestCase {

    public function testNormalizeBool(): void {
        $this->assertSame('1', AdminOptions::normalize(AdminOptions::TYPE_BOOL, '1'));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_BOOL, '0'));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_BOOL, ''));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_BOOL, 'true'));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_BOOL, 'false'));
        $this->assertSame('1', AdminOptions::normalize(AdminOptions::TYPE_BOOL, true));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_BOOL, false));
    }

    public function testNormalizeInt(): void {
        $this->assertSame('12', AdminOptions::normalize(AdminOptions::TYPE_INT, '12'));
        $this->assertSame('0', AdminOptions::normalize(AdminOptions::TYPE_INT, 'abc'));
        $this->assertSame('5', AdminOptions::normalize(AdminOptions::TYPE_INT, ' 5 '));
        $this->assertSame('-3', AdminOptions::normalize(AdminOptions::TYPE_INT, '-3'));
    }

    public function testNormalizeString(): void {
        $this->assertSame('hello', AdminOptions::normalize(AdminOptions::TYPE_STRING, ' hello '));
        $this->assertSame('', AdminOptions::normalize(AdminOptions::TYPE_STRING, ''));
    }

    public function testAllOptionsHaveKnownTypes(): void {
        $validTypes = [AdminOptions::TYPE_BOOL, AdminOptions::TYPE_INT, AdminOptions::TYPE_STRING];
        foreach (AdminOptions::OPTIONS as $key => $type) {
            $this->assertContains($type, $validTypes, "Option '$key' has unknown type '$type'");
        }
    }
}
