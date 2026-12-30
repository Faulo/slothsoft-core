<?php
declare(strict_types = 1);

namespace Slothsoft\Core\DBMS;

use mysqli;
use mysqli_driver;
use mysqli_result;
use mysqli_sql_exception;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\Configuration\ConfigurationRequiredException;

/**
 * ClientTest
 *
 * @see Client
 */
class ClientTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Client::class), "Failed to load class 'Slothsoft\Core\DBMS\Client'!");
    }
    
    public function testConfigurationRequired(): void {
        Client::clearDefaultAuthority();
        
        putenv(Client::ENV_CONNECTION_SERVER);
        putenv(Client::ENV_CONNECTION_USER);
        putenv(Client::ENV_CONNECTION_PASSWORD);
        putenv(Client::ENV_CONNECTION_PASSWORD_FILE);
        
        $this->expectException(ConfigurationRequiredException::class);
        
        Client::getDefaultAuthority();
    }
    
    public function testEnvironmentVariable(): void {
        Client::clearDefaultAuthority();
        
        putenv(Client::ENV_CONNECTION_SERVER . '=test-server');
        putenv(Client::ENV_CONNECTION_USER . '=test-user');
        putenv(Client::ENV_CONNECTION_PASSWORD . '=test-password');
        putenv(Client::ENV_CONNECTION_PASSWORD_FILE);
        
        $authority = Client::getDefaultAuthority();
        
        $this->assertEquals('test-server', $authority->server);
        
        $this->assertEquals('test-user', $authority->user);
        
        $this->assertEquals('test-password', $authority->password);
    }
    
    public function testEnvironmentVariableFile(): void {
        Client::clearDefaultAuthority();
        
        putenv(Client::ENV_CONNECTION_SERVER);
        putenv(Client::ENV_CONNECTION_USER);
        putenv(Client::ENV_CONNECTION_PASSWORD);
        putenv(Client::ENV_CONNECTION_PASSWORD_FILE);
        
        $file = temp_file(__CLASS__);
        file_put_contents($file, 'test-password-file');
        putenv(Client::ENV_CONNECTION_PASSWORD_FILE . '=' . $file);
        
        $authority = Client::getDefaultAuthority();
        
        $this->assertEquals('localhost', $authority->server);
        
        $this->assertEquals('root', $authority->user);
        
        $this->assertEquals('test-password-file', $authority->password);
    }
    
    public function testReconnectKeepsLegacyErrorHandlingWithStrictMysqliReportMode(): void {
        if (! extension_loaded('mysqli')) {
            $this->markTestSkipped('Client requires the mysqli extension.');
        }
        
        $driver = new mysqli_driver();
        $reportMode = $driver->report_mode;
        Client::setDefaultAuthority(new Authority('localhost', 'root', 'invalid-password'));
        
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $client = new Client();
            
            $this->assertFalse($client->reconnect());
        } finally {
            mysqli_report($reportMode);
            Client::clearDefaultAuthority();
        }
    }
    
    #[RunInSeparateProcess]
    public function testRecoversAfterServerClosesConnection(): void {
        if (! extension_loaded('mysqli')) {
            $this->markTestSkipped('The MariaDB fixture requires mysqli.');
        }
        error_reporting(E_ALL);
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $authority = new Authority('db', 'db', 'db');
        $control = new mysqli();
        $control->options(MYSQLI_OPT_CONNECT_TIMEOUT, 2);
        try {
            @$control->real_connect($authority->server, $authority->user, $authority->password, 'db');
        } catch (mysqli_sql_exception $e) {
            if (! in_array($e->getCode(), [2002, 2003, 2005, 1049], true)) {
                throw $e;
            }
            $this->markTestSkipped('The MariaDB test database is unavailable on host db.');
        }
        Client::setDefaultAuthority($authority);
        
        $client = new Client();
        $this->assertTrue($client->setDatabase('db'), 'Could not select the db database on host db.');
        $connectionId = $this->getConnectionId($client);
        $this->assertSame($connectionId, $this->getConnectionId($client));
        
        $this->assertTrue($control->query('KILL CONNECTION ' . $connectionId));
        $recoveredConnectionId = $this->getConnectionId($client);
        $this->assertNotSame($connectionId, $recoveredConnectionId);
        
        $this->assertTrue($control->query('KILL CONNECTION ' . $recoveredConnectionId));
        $this->assertTrue($client->setDatabase('db'));
        $control->close();
        $this->assertNotSame($recoveredConnectionId, $this->getConnectionId($client));
    }
    
    private function getConnectionId(Client $client): int {
        $result = $client->execute('SELECT CONNECTION_ID(), DATABASE(), @@character_set_connection');
        $this->assertInstanceOf(mysqli_result::class, $result);
        $session = $result->fetch_row();
        $result->free();
        
        $this->assertIsArray($session);
        $this->assertSame('db', $session[1]);
        $this->assertSame('utf8mb4', $session[2]);
        $connectionId = (int) $session[0];
        $this->assertGreaterThan(0, $connectionId);
        return $connectionId;
    }
    
    #[RunInSeparateProcess]
    public function testEscapePreservesScalarAndStringableInputs(): void {
        Client::setDefaultAuthority(new Authority('localhost', 'root', 'invalid-password'));
        $client = new Client();
        $database = new Database($client, 'test');
        $table = new Table($database, 'test');
        $stringable = new class {
            public function __toString(): string {
                return 'value';
            }
        };
        foreach ([42, 1.5, true, false, null, $stringable] as $value) {
            $expected = (string) $value;
            $this->assertSame($expected, $client->escape($value));
            $this->assertSame($expected, $database->escape($value));
            $this->assertSame($expected, $table->escape($value));
        }
        $method = new \ReflectionMethod(Client::class, '_get_update_data');
        $this->assertSame('`price`="1.5",`enabled`="1",`missing`=NULL', $method->invoke($client, [
            'price' => 1.5,
            'enabled' => true,
            'missing' => null
        ]));
    }
}
