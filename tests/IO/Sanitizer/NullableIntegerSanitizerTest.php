<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;

final class NullableIntegerSanitizerTest extends TestCase {
    
    public function testDefaultsToNull(): void {
        $sanitizer = new NullableIntegerSanitizer();
        
        $this->assertNull($sanitizer->getDefault());
        $this->assertNull($sanitizer->apply('12.5abc'));
        $this->assertNull($sanitizer->apply(null));
        $this->assertSame(0, $sanitizer->apply('0'));
    }
    
    public function testUsesCustomFallbackAndCoercesValidNumbers(): void {
        $sanitizer = new NullableIntegerSanitizer(7);
        
        $this->assertSame(7, $sanitizer->getDefault());
        $this->assertSame(7, $sanitizer->apply('0x'));
        $this->assertSame(0, $sanitizer->apply('1e-9999'));
        $this->assertSame(16, $sanitizer->apply('0x10'));
        $this->assertSame(777, $sanitizer->apply('0777'));
        $this->assertSame(-12, $sanitizer->apply('-12.5'));
    }
}
