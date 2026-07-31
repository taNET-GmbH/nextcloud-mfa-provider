<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

interface ICodeGenerator {
    public function generate(int $length = 6, string $alphabet = '0123456789'): string;
}
