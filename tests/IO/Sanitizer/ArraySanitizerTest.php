<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;
use stdClass;

final class ArraySanitizerTest extends TestCase {
    
    public function testUnconfiguredSanitizerPreservesArraysAndDefaults(): void {
        $default = ['fallback' => true];
        $sanitizer = new ArraySanitizer($default);
        $input = ['search' => ['price_gt' => '0.0'], 3 => null];
        
        $this->assertSame($input, $sanitizer->apply($input));
        $this->assertSame($default, $sanitizer->apply('malformed'));
    }
    
    public function testSanitizesNestedDeclaredFields(): void {
        $sanitizer = new ArraySanitizer([], [
            'search' => new ArraySanitizer([], [
                'name' => new StringSanitizer('any'),
                'price_gt' => new NullableFloatSanitizer(),
                'tags' => new TokenSanitizer([], ['rare'])
            ])
        ]);
        
        $this->assertSame(['search' => ['price_gt' => 0.0, 'tags' => ['rare']]], $sanitizer->apply([
            'search' => ['price_gt' => '0.0', 'tags' => ['rare', 'unknown'], 'extra' => 'ignored'],
            'unknown' => 'ignored'
        ]));
        $this->assertSame(['search' => ['price_gt' => null]], $sanitizer->apply(['search' => ['price_gt' => null]]));
        $this->assertSame(['search' => []], $sanitizer->apply(['search' => ['unexpected list entry']]));
        $this->assertSame(['search' => []], $sanitizer->apply(['search' => new stdClass()]));
        $this->assertSame([], $sanitizer->apply([]));
    }
    
    public function testSanitizesFallbackOnce(): void {
        $field = $this->createMock(SanitizerInterface::class);
        $field->expects($this->once())->method('apply')->with('1.25')->willReturn(1.25);
        $sanitizer = new ArraySanitizer(['price_gt' => '1.25', 'ignored' => true], ['price_gt' => $field]);
        
        $expected = ['price_gt' => 1.25];
        $this->assertSame([$expected, $expected], [$sanitizer->getDefault(), $sanitizer->getDefault()]);
        $this->assertSame($expected, $sanitizer->apply('malformed'));
        $this->assertSame([], $sanitizer->apply([]));
    }
    
    public function testEmptyFieldMapDiscardsAllKeys(): void {
        $sanitizer = new ArraySanitizer(['price_gt' => '1.25'], []);
        
        $this->assertSame([], $sanitizer->apply(['price_gt' => '0.0']));
        $this->assertSame([], $sanitizer->getDefault());
    }
}
