<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NumericSanitizerInputTest
 *
 * @see NumericSanitizerInput
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NumericSanitizerInputTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NumericSanitizerInput::class), 'Failed to load class ' . NumericSanitizerInput::class . '.');
    }
}