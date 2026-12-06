<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;
use stdClass;

final class StringSanitizerTest extends TestCase {
    
    public function testCoercesScalarsAndStringableObjects(): void {
        $sanitizer = new StringSanitizer('fallback');
        $stringable = new class() {
            public function __toString(): string {
                return 'object value';
            }
        };
        
        $this->assertSame('0', $sanitizer->apply(0));
        $this->assertSame('1', $sanitizer->apply(true));
        $this->assertSame('object value', $sanitizer->apply($stringable));
        $this->assertSame('fallback', $sanitizer->apply(false));
    }
    
    public function testUsesDefaultForUnsupportedValues(): void {
        $sanitizer = new StringSanitizer('fallback', static fn(string $value): string => '[' . $value . ']');
        
        $this->assertSame('[fallback]', $sanitizer->apply(['value']));
        $this->assertSame('[fallback]', $sanitizer->apply(new stdClass()));
        $this->assertSame('[fallback]', $sanitizer->apply(null));
    }
    
    public function testAppliesClosureBeforeCheckingForEmptyResult(): void {
        $sanitizer = new StringSanitizer(' fallback ', static fn(string $value): string => trim($value));
        
        $this->assertSame('value', $sanitizer->apply(' value '));
        $this->assertSame('0', $sanitizer->apply(0));
        $this->assertSame('fallback', $sanitizer->apply('   '));
        $this->assertSame('fallback', $sanitizer->getDefault());
    }
    
    public function testMemoizesAnEmptySanitizedDefault(): void {
        $inputs = [];
        $sanitizer = new StringSanitizer('   ', static function (string $value) use (&$inputs): string {
            $inputs[] = $value;
            return trim($value);
        });
        
        $this->assertSame('value', $sanitizer->apply(' value '));
        $this->assertSame(['', ''], [$sanitizer->getDefault(), $sanitizer->getDefault()]);
        $this->assertSame('', $sanitizer->apply(null));
        $this->assertSame([' value ', '   '], $inputs);
    }
}
