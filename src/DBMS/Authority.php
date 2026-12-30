<?php
declare(strict_types = 1);

namespace Slothsoft\Core\DBMS;

use SensitiveParameter;

/**
 * Legacy DBMS connection credentials value object.
 *
 * @author Daniel Schulz
 * @since 2018-03-29
 */
final class Authority {
    
    public function __construct(
        public string $server,
        public string $user,
        #[SensitiveParameter] public string $password
    ) {
    }
}
