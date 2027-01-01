<?php
declare(strict_types = 1);

namespace Slothsoft\Core\StreamWrapper;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FlushableStreamWrapperInterfaceTest
 *
 * @see FlushableStreamWrapperInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FlushableStreamWrapperInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(FlushableStreamWrapperInterface::class), 'Failed to load interface ' . FlushableStreamWrapperInterface::class . '.');
    }
}