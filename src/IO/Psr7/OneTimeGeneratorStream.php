<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Psr7;

use BadMethodCallException;
use Generator;
use Psr\Http\Message\StreamInterface;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;

final class OneTimeGeneratorStream implements StreamInterface {
    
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
        $this->state = GeneratorStreamState::Exhausted;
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
    
    /**
     * @throws BadMethodCallException
     */
    public function getContents(): string {
        throw new BadMethodCallException('Cannot getContents a OneTimeGeneratorStream.');
    }
    
    public function __toString(): string {
        return 'OneTimeGeneratorStream';
    }
    
    /**
     * @return null
     */
    public function getSize() {
        return null;
    }
    
    /**
     * @throws BadMethodCallException
     */
    public function tell(): int {
        throw new BadMethodCallException('Cannot tell a OneTimeGeneratorStream.');
    }
    
    public function isReadable(): bool {
        return true;
    }
    
    private string $buffer = '';
    
    private int $bufferIndex = 0;
    
    private int $bufferSize = 0;
    
    /**
     * @throws BadMethodCallException
     */
    public function read(int $length): string {
        $this->init();
        
        if ($this->eof()) {
            throw new BadMethodCallException('Reached eof of OneTimeGeneratorStream.');
        }
        
        if ($this->bufferIndex === $this->bufferSize) {
            // read next chunk
            
            if ($this->state === GeneratorStreamState::FirstChunk) {
                $this->state = GeneratorStreamState::Reading;
            } else {
                $this->getGenerator()->next();
            }
            
            $this->buffer = (string) $this->getGenerator()->current();
            $this->bufferIndex = 0;
            $this->bufferSize = strlen($this->buffer);
            
            if (! $this->getGenerator()->valid()) {
                $this->state = GeneratorStreamState::Exhausted;
                $this->close();
            }
        }
        
        $read = min($this->bufferSize - $this->bufferIndex, $length);
        $result = substr($this->buffer, $this->bufferIndex, $read);
        $this->bufferIndex += $read;
        return $result;
    }
    
    public function isSeekable(): bool {
        return false;
    }
    
    /**
     * @throws BadMethodCallException
     */
    public function seek(int $offset, int $whence = SEEK_SET): void {
        throw new BadMethodCallException('Cannot seek a OneTimeGeneratorStream.');
    }
    
    public function isWritable(): bool {
        return false;
    }
    
    /**
     * @throws BadMethodCallException
     */
    public function write(string $string): int {
        throw new BadMethodCallException('Cannot write a OneTimeGeneratorStream.');
    }
}
