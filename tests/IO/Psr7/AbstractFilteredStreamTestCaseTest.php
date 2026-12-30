<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

use PHPUnit\Framework\TestCase;

/**
 * AbstractFilteredStreamTestCaseTest
 *
 * @see AbstractFilteredStreamTestCase
 */
final class AbstractFilteredStreamTestCaseTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AbstractFilteredStreamTestCase::class), "Failed to load class 'Slothsoft\Core\IO\Psr7\AbstractFilteredStreamTestCase'!");
    }
}