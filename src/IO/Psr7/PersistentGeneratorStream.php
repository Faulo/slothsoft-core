<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

use BadMethodCallException;
use Generator;
use Psr\Http\Message\StreamInterface;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

final class PersistentGeneratorStream implements StreamInterface {
    
    private ?ChunkWriterInterface $writer;
    
    private ?Generator $generator = null;
    
    private GeneratorStreamState $state = GeneratorStreamState::Uninitialized;
    
    public function __construct(ChunkWriterInterface $writer) {
        $this->writer = $writer;
    }
    
    private function getGenerator(): Generator {
        if ($this->generator === null) {
            throw new BadMethodCallException('The stream generator is closed.');
        }
        return $this->generator;
    }
    
    private function init(): void {
        if ($this->state === GeneratorStreamState::Aborted) {
            throw new BadMethodCallException('The PersistentGeneratorStream was closed before it could finish reading its data.');
        }
        
        if ($this->state === GeneratorStreamState::Uninitialized) {
            if ($this->writer === null) {
                throw new BadMethodCallException('The stream writer is closed.');
            }
            $this->generator = $this->writer->toChunks();
            $this->state = $this->getGenerator()->valid()
                ? GeneratorStreamState::FirstChunk
                : GeneratorStreamState::Exhausted;
        }
    }
    
    public function eof(): bool {
        $this->init();
        
        return $this->state === GeneratorStreamState::Exhausted and $this->bufferIndex >= $this->bufferSize;
    }
    
    public function rewind(): void {
        $this->seek(0);
    }
    
    public function close(): void {
        $this->writer = null;
        $this->generator = null;
        if ($this->state !== GeneratorStreamState::Exhausted) {
            $this->state = GeneratorStreamState::Aborted;
        }
    }
    
    /**
     * @return null
     */
    public function detach() {
        $this->close();
        return null;
    }
    
    /**
     * @return ?array<mixed>
     */
    public function getMetadata(?string $key = null): ?array {
        return $key === null
            ? []
            : null;
    }
    
    public function getContents(): string {
        $this->init();
        
        if ($this->state === GeneratorStreamState::Exhausted) {
            $index = $this->bufferIndex;
            $this->bufferIndex = $this->bufferSize;
            return $index === 0
                ? $this->buffer
                : substr($this->buffer, $index);
        }
        
        return $this->read(PHP_INT_MAX);
    }
    
    public function __toString(): string {
        $this->init();
        
        if ($this->state === GeneratorStreamState::Exhausted) {
            return $this->buffer;
        }
        
        $this->bufferIndex = 0;
        
        return $this->read(PHP_INT_MAX);
    }
    
    public function getSize(): int {
        $this->init();
        
        if ($this->state !== GeneratorStreamState::Exhausted) {
            $index = $this->bufferIndex;
            $this->read(PHP_INT_MAX);
            $this->bufferIndex = $index;
        }
        
        return $this->bufferSize;
    }
    
    public function tell(): int {
        return $this->bufferIndex;
    }
    
    public function isReadable(): bool {
        return true;
    }
    
    private string $buffer = '';
    
    private int $bufferIndex = 0;
    
    private int $bufferSize = 0;
    
    public function read(int $length): string {
        $this->init();
        
        if ($this->state !== GeneratorStreamState::Exhausted) {
            while ($this->bufferSize - $this->bufferIndex < $length) {
                if ($this->state === GeneratorStreamState::FirstChunk) {
                    $this->state = GeneratorStreamState::Reading;
                } else {
                    $this->getGenerator()->next();
                }
                
                $this->buffer .= $this->getGenerator()->current();
                $this->bufferSize = strlen($this->buffer);
                
                if (! $this->getGenerator()->valid()) {
                    $this->state = GeneratorStreamState::Exhausted;
                    $this->close();
                    break;
                }
            }
        }
        
        if ($length > $this->bufferSize) {
            $length = $this->bufferSize;
        }
        
        $result = substr($this->buffer, $this->bufferIndex, $length);
        $this->bufferIndex = min($this->bufferIndex + $length, $this->bufferSize);
        
        return $result;
    }
    
    public function isSeekable(): bool {
        return true;
    }
    
    /**
     * @throws BadMethodCallException
     */
    public function seek(int $offset, int $whence = SEEK_SET): void {
        if ($whence === SEEK_SET) {
            while ($this->state === GeneratorStreamState::Reading) {
                $this->read(PHP_INT_MAX);
            }
            
            $this->bufferIndex = $offset;
        } else {
            throw new BadMethodCallException('Cannot seek a PersistentGeneratorStream.');
        }
    }
    
    public function isWritable(): bool {
        return false;
    }
    
    /**
     * @throws BadMethodCallException
     */
    public function write(string $string): int {
        throw new BadMethodCallException('Cannot write a PersistentGeneratorStream.');
    }
}
