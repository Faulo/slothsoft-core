<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XSLT\Inputs;

use PHPUnit\Framework\TestCase;

/**
 * FileInputTest
 *
 * @see FileInput
 */
final class FileInputTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileInput::class), "Failed to load class 'Slothsoft\Core\XSLT\Inputs\FileInput'!");
    }
}