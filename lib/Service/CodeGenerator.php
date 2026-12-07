<?php

declare(strict_types=1);

namespace OCA\MfaProvider\Service;

final class CodeGenerator implements ICodeGenerator {
    #[\Override]
    public function generate(int $length = 6, string $alphabet = '0123456789'): string {
        $token = '';
        $maxIndex = strlen($alphabet) - 1;
        for ($i = 0; $i < $length; $i++) {
            $token .= $alphabet[random_int(0, $maxIndex)];
        }
        return $token;
    }
}
