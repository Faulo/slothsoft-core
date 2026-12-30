<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO;

final class WriterData {
    
    /** @return array<string, array{string}> */
    public static function fileContents(): array {
        return [
            'text' => ["Hello, world!\n"],
            'empty' => [''],
            'binary' => ["\x00\xff\r\n\x80"]
        ];
    }
    
    /** @return iterable<string, array{string}> */
    public static function strings(): iterable {
        foreach (self::chunks() as $name => $chunks) {
            yield $name => [implode('-', $chunks)];
        }
    }
    
    /** @return iterable<string, list<string>> */
    public static function chunks(): iterable {
        yield '1-2-3' => ['one', 'two', 'three'];
        yield 'hello world' => ['hello', 'world'];
    }
}
