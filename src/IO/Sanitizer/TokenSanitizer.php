<?php
declare(strict_types = 1);

namespace Slothsoft\Core\IO\Sanitizer;

final class TokenSanitizer implements SanitizerInterface {
    
    /** @var array<mixed> */
    private array $default;
    
    /** @var array<array-key, mixed>|null */
    private ?array $sanitizedDefault = null;
    
    /** @var list<string>|null */
    private ?array $allowedTokens;
    
    /**
     * @param array<mixed> $default
     * @param list<string>|null $allowedTokens Exact string matches. Null accepts all tokens.
     */
    public function __construct(array $default = [], ?array $allowedTokens = null) {
        $this->default = $default;
        $this->allowedTokens = $allowedTokens;
    }
    
    /**
     * @param mixed $value
     * @return array<mixed>
     */
    public function apply($value): array {
        if (is_string($value)) {
            $result = [];
            foreach ((preg_split('~\s+~', $value) ?: []) as $val) {
                $val = trim($val);
                if (strlen($val)) {
                    $result[] = $val;
                }
            }
            return $this->filterTokens($result);
        }
        if (is_array($value)) {
            return $this->filterTokens($value);
        }
        return $this->getDefault();
    }
    
    /**
     * @return array<mixed>
     */
    public function getDefault(): array {
        return $this->sanitizedDefault ??= $this->filterTokens($this->default);
    }
    
    /**
     * @param array<array-key, mixed> $tokens
     * @return array<array-key, mixed>
     */
    private function filterTokens(array $tokens): array {
        if (! isset($this->allowedTokens)) {
            return $tokens;
        }
        
        $result = [];
        foreach ($tokens as $token) {
            if (is_string($token) && in_array($token, $this->allowedTokens, true)) {
                $result[] = $token;
            }
        }
        return $result;
    }
}
