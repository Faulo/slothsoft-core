<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Writable\Delegates;

use Generator;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Constraint\IsIdentical;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

/**
 * ChunkWriterFromChunkWriterDelegateTest
 *
 * @see ChunkWriterFromChunkWriterDelegate
 */
final class ChunkWriterFromChunkWriterDelegateTest extends TestCase implements ChunkWriterInterface {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ChunkWriterFromChunkWriterDelegate::class), "Failed to load class 'Slothsoft\Core\IO\Writable\Delegates\ChunkWriterFromChunkWriterDelegate'!");
    }
    
    /** @var array<mixed> */
    private static array $values;
    
    public static function setUpBeforeClass(): void {
        self::$values = [];
        foreach (range(0, 1_000) as $i) {
            self::$values[] = (string) ($i * $i);
        }
    }
    
    public function toChunks(): Generator {
        yield from self::$values;
    }
    
    /**
     *
     * @param positive-int $count
     */
    #[TestWith([1])]
    #[TestWith([2])]
    #[TestWith([3])]
    public function test_values(int $count): void {
        $sut = new ChunkWriterFromChunkWriterDelegate(function () {
            return $this;
        });
        
        $expected = self::$values;
        for ($i = 0; $i < $count; $i++) {
            $actual = [
                ...$sut->toChunks()
            ];
            $this->assertThat($actual, new IsIdentical($expected));
        }
    }
}