<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use PHPUnit\Framework\TestCase;
use stdClass;

final class FileNameSanitizerTest extends TestCase {
    
    public function testSanitizesStringsAndStringableObjectsAsFilenames(): void {
        $sanitizer = new FileNameSanitizer('fallback');
        $stringable = new class() {
            public function __toString(): string {
                return ' report: July?.pdf ';
            }
        };
        
        $this->assertSame('report - July.pdf', $sanitizer->apply(' report: July?.pdf '));
        $this->assertSame('report - July.pdf', $sanitizer->apply($stringable));
    }
    
    public function testUsesSanitizedDefaultForEmptyFilenamesAndUnsupportedValues(): void {
        $sanitizer = new FileNameSanitizer(' fallback?.txt ');
        
        $this->assertSame('fallback.txt', $sanitizer->getDefault());
        $this->assertSame('fallback.txt', $sanitizer->apply('?!<>'));
        $this->assertSame('fallback.txt', $sanitizer->apply(['report.pdf']));
        $this->assertSame('fallback.txt', $sanitizer->apply(new stdClass()));
    }
}
