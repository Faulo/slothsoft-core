<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use Slothsoft\Core\FileSystem;

final class FileNameSanitizer implements SanitizerInterface {
    
    private readonly StringSanitizer $sanitizer;
    
    public function __construct(string $default = '') {
        $this->sanitizer = new StringSanitizer($default, FileSystem::filenameSanitize(...));
    }
    
    public function apply(mixed $value): string {
        return $this->sanitizer->apply($value);
    }
    
    public function getDefault(): string {
        return $this->sanitizer->getDefault();
    }
}
