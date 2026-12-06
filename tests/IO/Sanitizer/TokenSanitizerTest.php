<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;

final class TokenSanitizerTest extends TestCase {
    
    public function testUnconfiguredSanitizerPreservesLegacyBehavior(): void {
        $default = ['fallback' => 'names'];
        $sanitizer = new TokenSanitizer($default);
        $input = ['key' => 'printings', 3 => 0, 'nested' => ['names']];
        
        $this->assertSame(['names', 'unknown', 'printings'], $sanitizer->apply(" names\tunknown\nprintings "));
        $this->assertSame($input, $sanitizer->apply($input));
        $this->assertSame($default, $sanitizer->apply(null));
    }
    
    public function testAllowListMatchesStringsExactlyAndPreservesOrder(): void {
        $sanitizer = new TokenSanitizer([], ['names', 'printings', '0']);
        $expected = ['printings', '0', 'names', 'printings'];
        
        $this->assertSame($expected, $sanitizer->apply(" printings\tunknown 0 Names names\nprintings "));
        $this->assertSame($expected, $sanitizer->apply(['mode' => 'printings', 'unknown', 0, '0', ['names'], 'Names', 'names', 'printings']));
    }
    
    public function testFiltersFallbackAndKeepsExplicitEmptyInput(): void {
        $sanitizer = new TokenSanitizer(['unknown', 'names'], ['names']);
        
        $this->assertSame(['names'], $sanitizer->getDefault());
        $this->assertSame(['names'], $sanitizer->apply(null));
        $this->assertSame([], $sanitizer->apply([]));
        $this->assertSame([], $sanitizer->apply('unknown'));
    }
    
    public function testEmptyAllowListAcceptsNoTokens(): void {
        $sanitizer = new TokenSanitizer(['names'], []);
        
        $this->assertSame([], $sanitizer->apply('names'));
        $this->assertSame([], $sanitizer->apply(['names']));
        $this->assertSame([], $sanitizer->getDefault());
    }
}
