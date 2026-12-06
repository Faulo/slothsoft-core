<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

use Closure;
use Slothsoft\Core\FileSystem;

final class FileNameSanitizer implements SanitizerInterface {
    
    private StringSanitizer $satinizer;
    
    /**
     * @param string $default
     */
    public function __construct(string $default = '') {
        $this->satinizer = new StringSanitizer($default, Closure::fromCallable([FileSystem::class, 'filenameSanitize']));
    }
    
    /**
     * @param mixed $value
     * @return string
     */
    public function apply($value): string {
        return $this->satinizer->apply($value);
    }
    
    /**
     * @return string
     */
    public function getDefault(): string {
        return $this->satinizer->getDefault();
    }
}
