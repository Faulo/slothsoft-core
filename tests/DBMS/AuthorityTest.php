<?php
declare(strict_types = 1);

namespace Slothsoft\Core\DBMS;

use PHPUnit\Framework\TestCase;

/**
 * AuthorityTest
 *
 * @see Authority
 */
final class AuthorityTest extends TestCase {
    
    public function testPreservesNamedArgumentsAndMutableCredentials(): void {
        $authority = new Authority(user: 'reader', password: 'secret', server: 'db');
        $this->assertSame('reader', $authority->user);
        $this->assertSame('db', $authority->server);
        $this->assertSame('secret', $authority->password);
        $authority->password = 'changed';
        $this->assertSame('changed', $authority->password);
    }
}