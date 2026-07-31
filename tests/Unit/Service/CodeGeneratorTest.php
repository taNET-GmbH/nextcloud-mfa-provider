<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Tests\Unit\Service;

use OCA\MfaProvider\Service\CodeGenerator;
use PHPUnit\Framework\TestCase;

final class CodeGeneratorTest extends TestCase {

    private CodeGenerator $generator;

    protected function setUp(): void {
        $this->generator = new CodeGenerator();
    }

    public function testGeneratesSixDigitsByDefault(): void {
        $token = $this->generator->generate();
        $this->assertMatchesRegularExpression('/^[0-9]{6}$/', $token);
    }

    public function testGeneratesRequestedLength(): void {
        $token = $this->generator->generate(8);
        $this->assertMatchesRegularExpression('/^[0-9]{8}$/', $token);
    }

    public function testUsesOnlyAlphabetCharacters(): void {
        for ($i = 0; $i < 50; $i++) {
            $token = $this->generator->generate(10, 'ab');
            $this->assertMatchesRegularExpression('/^[ab]{10}$/', $token);
        }
    }

    public function testTokensAreNotConstant(): void {
        $tokens = [];
        for ($i = 0; $i < 20; $i++) {
            $tokens[] = $this->generator->generate(10);
        }
        $this->assertGreaterThan(1, count(array_unique($tokens)));
    }
}
