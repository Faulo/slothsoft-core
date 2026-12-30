<?php
declare(strict_types = 1);

namespace Slothsoft\Core\Configuration;

use PHPUnit\Framework\TestCase;

/**
 * FileConfigurationFieldTest
 *
 * @see FileConfigurationField
 */
final class FileConfigurationFieldTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileConfigurationField::class), "Failed to load class 'Slothsoft\Core\Configuration\FileConfigurationField'!");
    }
}