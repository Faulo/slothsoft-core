<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;
use stdClass;

final class IntegerSanitizerTest extends TestCase {
    
    public function testCoercesCompleteNumbers(): void {
        $sanitizer = new IntegerSanitizer(7);
        $stringable = new class() {
            public function __toString(): string {
                return '-12';
            }
        };
        
        $this->assertSame(0, $sanitizer->apply('0'));
        $this->assertSame(12, $sanitizer->apply('12.5'));
        $this->assertSame(-12, $sanitizer->apply(-12.5));
        $this->assertSame(12, $sanitizer->apply(" \t+12 \n"));
        $this->assertSame(1000, $sanitizer->apply('1e3'));
        $this->assertSame(0, $sanitizer->apply('1e-9999'));
        $this->assertSame(1, $sanitizer->apply(true));
        $this->assertSame(-12, $sanitizer->apply($stringable));
    }
    
    public function testMalformedOrUnsupportedValuesUseTheDefault(): void {
        $sanitizer = new IntegerSanitizer(7);
        
        $this->assertSame(7, $sanitizer->apply('12.5abc'));
        $this->assertSame(7, $sanitizer->apply('abc12'));
        $this->assertSame(7, $sanitizer->apply('1 2'));
        $this->assertSame(7, $sanitizer->apply(false));
        $this->assertSame(7, $sanitizer->apply(['12']));
        $this->assertSame(7, $sanitizer->apply(new stdClass()));
    }
    
    public function testCoercesHexadecimalAndLeadingZeroNumbers(): void {
        $sanitizer = new IntegerSanitizer(7);
        
        $this->assertSame(16, $sanitizer->apply('0x10'));
        $this->assertSame(-42, $sanitizer->apply(" \t-0X2A \n"));
        $this->assertSame(777, $sanitizer->apply('0777'));
        $this->assertSame(-42, $sanitizer->apply('-0042'));
        $this->assertSame(8, $sanitizer->apply('08'));
        $this->assertSame(8, $sanitizer->apply('08.5'));
        $this->assertSame(80, $sanitizer->apply('08e1'));
        $this->assertSame(7, $sanitizer->apply('0x'));
        $this->assertSame(7, $sanitizer->apply('0x10g'));
    }
    
    public function testPreservesNativeIntegerLimitsAndRejectsOverflow(): void {
        $sanitizer = new IntegerSanitizer(7);
        
        $this->assertSame(PHP_INT_MAX, $sanitizer->apply((string) PHP_INT_MAX));
        $this->assertSame(PHP_INT_MAX, $sanitizer->apply('0x' . dechex(PHP_INT_MAX)));
        $this->assertSame(PHP_INT_MAX, $sanitizer->apply('0' . PHP_INT_MAX));
        $this->assertSame(PHP_INT_MIN, $sanitizer->apply((string) PHP_INT_MIN));
        $this->assertSame(PHP_INT_MIN, $sanitizer->apply((float) PHP_INT_MIN - 0.5));
        $this->assertSame(7, $sanitizer->apply(PHP_INT_MAX . '0'));
        $this->assertSame(7, $sanitizer->apply((float) PHP_INT_MAX + 1.0));
        $this->assertSame(7, $sanitizer->apply(1.0e100));
        $this->assertSame(7, $sanitizer->apply(INF));
        $this->assertSame(7, $sanitizer->apply(NAN));
    }
}
