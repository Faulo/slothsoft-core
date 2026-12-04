<?php
declare(strict_types = 1);

namespace Slothsoft\Core;

use DOMDocument;
use DOMNode;
use DOMXPath;
use Exception;
use Slothsoft\Core\Calendar\DateTimeFormatter;
use Slothsoft\Core\Calendar\Seconds;
use Slothsoft\Core\Configuration\ConfigurationField;
use Slothsoft\Core\Configuration\DirectoryConfigurationField;
use Slothsoft\Core\DBMS\Manager;
use Slothsoft\Core\DBMS\Table;

/**
 * Legacy cache and remote loading facade.
 *
 * @author Daniel Schulz
 * @since 2014-07-25
 * @deprecated Included for historical compatibility only. This API is out of support and should not be used in new code.
 */
final class Storage implements EphemeralStorageInterface {
    
    private static function logEnabled(): ConfigurationField {
        static $field;
        if ($field === null) {
            $field = new ConfigurationField(false);
        }
        return $field;
    }
    
    /**
     * @param bool $value
     * @return void
     */
    public static function setLogEnabled(bool $value) {
        self::logEnabled()->setValue($value);
    }
    
    /**
     * @return bool
     */
    public static function getLogEnabled(): bool {
        return self::logEnabled()->getValue();
    }
    
    private static function logDirectory(): ConfigurationField {
        static $field;
        if ($field === null) {
            $field = new DirectoryConfigurationField(ServerEnvironment::getLogDirectory() . 'core-storage');
        }
        return $field;
    }
    
    /**
     * @param string $directory
     * @return void
     */
    public static function setLogDirectory(string $directory) {
        self::logDirectory()->setValue($directory);
    }
    
    /**
     * @return string
     */
    public static function getLogDirectory(): string {
        return self::logDirectory()->getValue();
    }
    
    private static function touchOnExit(): ConfigurationField {
        static $field;
        if ($field === null) {
            $field = new ConfigurationField(false);
        }
        return $field;
    }
    
    /**
     * @param bool $value
     * @return void
     */
    public static function setTouchOnExit(bool $value) {
        self::touchOnExit()->setValue($value);
    }
    
    /**
     * @return bool
     */
    public static function getTouchOnExit(): bool {
        return self::touchOnExit()->getValue();
    }
    
    /** @var array<mixed> */
    protected static array $storageList = [];
    
    /**
     *
     * @param string $name
     * @return EphemeralStorageInterface
     */
    public static function loadStorage(string $name): EphemeralStorageInterface {
        if (! isset(self::$storageList[$name])) {
            self::$storageList[$name] = new Storage($name);
            if (! self::$storageList[$name]->dbmsTable) {
                self::$storageList[$name] = new CacheDirectoryStorage($name);
            }
        }
        return self::$storageList[$name];
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return ?DOMDocument
     * @throws Exception
     */
    public static function loadExternalDocument(string $uri, ?int $cacheTime = null, $data = null, $options = null): ?DOMDocument {
        $cacheTime = (int) $cacheTime;
        self::_httpOptions($options);
        $storage = self::_getStorageByURI($uri);
        $name = self::_name($options, $uri, $data);
        $nowTime = time();
        $storageTime = $nowTime - $cacheTime;
        if (self::_randomCheck() or ! $storage->exists($name, $storageTime)) {
            $req = self::_httpRequest($options, $uri, $data);
            if ($req->responseXML) {
                $res = $storage->storeDocument($name, $req->responseXML, $nowTime);
                if (! $res) {
                    return $req->responseXML;
                }
            }
        }
        return $storage->retrieveDocument($name, $storageTime);
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return boolean
     * @throws Exception
     */
    public static function clearExternalDocument(string $uri, ?int $cacheTime = null, $data = null, $options = null): bool {
        $cacheTime = (int) $cacheTime;
        self::_httpOptions($options);
        $storage = self::_getStorageByURI($uri);
        $name = self::_name($options, $uri, $data);
        return $storage->delete($name);
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return ?DOMXPath
     * @throws Exception
     */
    public static function loadExternalXPath(string $uri, ?int $cacheTime = null, $data = null, $options = null): ?DOMXPath {
        $ret = null;
        if ($doc = self::loadExternalDocument($uri, $cacheTime, $data, $options)) {
            $ret = DOMHelper::loadXPath($doc);
        }
        return $ret;
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return mixed
     * @throws Exception
     */
    public static function loadExternalJSON(string $uri, ?int $cacheTime = null, $data = null, $options = null) {
        $cacheTime = (int) $cacheTime;
        self::_httpOptions($options);
        $storage = self::_getStorageByURI($uri);
        $name = self::_name($options, $uri, $data);
        $nowTime = time();
        $storageTime = $nowTime - $cacheTime;
        if (! $storage->exists($name, $storageTime)) {
            $req = self::_httpRequest($options, $uri, $data);
            if ($req->responseText) {
                $storage->store($name, $req->responseText, $nowTime);
            }
        }
        return $storage->retrieveJSON($name, $storageTime);
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return ?string
     * @throws Exception
     */
    public static function loadExternalFile(string $uri, ?int $cacheTime = null, $data = null, $options = null): ?string {
        $cacheTime = (int) $cacheTime;
        self::_httpOptions($options);
        
        if ($options['nocache']) {
            return self::_httpRequest($options, $uri, $data)->responseText;
        }
        
        $storage = self::_getStorageByURI($uri);
        $name = self::_name($options, $uri, $data);
        $nowTime = time();
        $storageTime = $nowTime - $cacheTime;
        
        $ret = $storage->retrieve($name, $storageTime);
        if ($ret === null) {
            $req = self::_httpRequest($options, $uri, $data);
            if ($req->responseText) {
                $storage->store($name, $req->responseText, $nowTime);
                $ret = $req->responseText;
            }
        }
        
        return $ret;
    }
    
    /**
     *
     * @param string $uri
     * @param ?int $cacheTime
     * @param mixed $data
     * @param mixed $options
     * @return array<array-key, mixed>
     * @throws Exception
     */
    public static function loadExternalHeader(string $uri, ?int $cacheTime = null, $data = null, $options = null): array {
        $cacheTime = (int) $cacheTime;
        self::_httpOptions($options);
        $options['method'] = 'HEAD';
        $storage = self::_getStorageByURI($uri);
        $name = self::_name($options, $uri, $data);
        $nowTime = time();
        $storageTime = $nowTime - $cacheTime;
        
        $ret = self::_randomCheck() ? null : $storage->retrieveJSON($name, $storageTime);
        if ($ret === null) {
            $req = self::_httpRequest($options, $uri, $data);
            $ret = XMLHttpRequest::parseHeaderList($req->getAllResponseHeaders());
            $ret['status'] = $req->status;
            $storage->storeJSON($name, $ret, $nowTime);
        }
        
        return $ret;
    }
    
    /**
     * randomly force-download an already existing resource
     *
     * @return boolean
     */
    protected static function _randomCheck(): bool {
        return ! rand(0, 999);
    }
    
    /**
     * @param array<mixed> $options
     * @param mixed $uri
     * @param mixed $data
     * @return XMLHttpRequest
     * @throws Exception
     */
    protected static function _httpRequest(array $options, $uri, $data): XMLHttpRequest {
        // echo sprintf('XMLHttpRequest %s "%s"...%s', $options['method'], $uri, PHP_EOL);
        $req = new XMLHttpRequest();
        $req->open($options['method'], $uri);
        
        if (isset($options['followRedirects'])) {
            $req->followRedirects = (int) (bool) $options['followRedirects'];
        }
        
        if (isset($options['oauth'])) {
            $options['header']['authorization'] = self::_httpOAuth($options, $uri);
        }
        
        if (isset($options['cookieFile'])) {
            $req->setCookieFile($options['cookieFile']);
        }
        
        if (! isset($options['header']['referer'])) {
            $refererURI = $uri;
            $refererParam = parse_url($refererURI) ?: [];
            if (! isset($refererParam['scheme'])) {
                $refererParam['scheme'] = 'http';
            }
            if (! isset($refererParam['host'])) {
                $refererParam['host'] = 'slothsoft.net';
            }
            if (! isset($refererParam['path'])) {
                $refererParam['path'] = '';
            }
            $refererURI = sprintf('%s://%s%s', $refererParam['scheme'], $refererParam['host'], $refererParam['path']);
            $options['header']['referer'] = $refererURI;
        }
        if ($options['header']['referer'] === false) {
            unset($options['header']['referer']);
        }
        
        foreach ($options['header'] as $key => $val) {
            $req->setRequestHeader($key, $val);
        }
        
        if (! defined('PHPUNIT_COMPOSER_INSTALL')) {
            // TODO/HACK: only run requests if not doing tests
            $req->send($data);
        }
        return $req;
    }
    
    /**
     *
     * @param mixed $options
     * @return void
     */
    protected static function _httpOptions(&$options) {
        if (! is_array($options)) {
            $options = [
                'method' => $options
            ];
        }
        if (! isset($options['method'])) {
            $options['method'] = 'GET';
        }
        if (! isset($options['header'])) {
            $options['header'] = [];
        }
        if (! isset($options['cache'])) {
            $options['cache'] = 0;
        }
        if (! isset($options['nocache'])) {
            $options['nocache'] = false;
        }
    }
    
    /**
     * @param array<mixed> $options
     * @param string $uri
     * @return string
     */
    protected static function _httpOAuth(array $options, string $uri): string {
        $params = [];
        $params['realm'] = $uri;
        $params['oauth_consumer_key'] = $options['oauth']['appToken'];
        $params['oauth_token'] = $options['oauth']['accessToken'];
        $params['oauth_nonce'] = time();
        $params['oauth_timestamp'] = time();
        $params['oauth_signature_method'] = 'HMAC-SHA1';
        $params['oauth_version'] = '1.0';
        
        $values = [];
        foreach ($params as $key => $val) {
            if ($key !== 'realm') {
                $key = rawurlencode($key);
                $val = rawurlencode($val);
                $values[$key] = $key . '=' . $val;
            }
        }
        ksort($values);
        
        $baseString = [];
        $baseString[] = $options['method'];
        $baseString[] = $uri;
        $baseString[] = implode('&', $values);
        
        foreach ($baseString as &$val) {
            $val = rawurlencode($val);
        }
        unset($val);
        $baseString = implode('&', $baseString);
        
        $signatureKey = rawurlencode($options['oauth']['appSecret']) . '&' . rawurlencode($options['oauth']['accessSecret']);
        $rawSignature = hash_hmac('sha1', $baseString, $signatureKey, true);
        $oAuthSignature = base64_encode($rawSignature);
        
        $params['oauth_signature'] = $oAuthSignature;
        
        $arr = [];
        foreach ($params as $key => $val) {
            $arr[] = sprintf('%s="%s"', $key, $val);
        }
        
        return sprintf('OAuth %s', implode(', ', $arr));
    }
    
    /**
     *
     * @param string $uri
     * @return EphemeralStorageInterface
     * @throws Exception
     */
    protected static function _getStorageByURI(string $uri): EphemeralStorageInterface {
        $scheme = self::_getSchemeFromURI($uri);
        $host = self::_getHostFromURI($uri);
        $storageName = sprintf('%s-%s', $scheme, $host);
        if ($storageName === '-') {
            throw new Exception(sprintf('Cannot determine storage for uri "%s"!', $uri));
        }
        return self::loadStorage($storageName);
    }
    
    /**
     * @param mixed $uri
     * @return string
     * @throws Exception
     */
    public static function _getStorageNameFromURI($uri): string {
        $arr = parse_url(strtolower($uri));
        if ($arr === false) {
            throw new Exception('Cannot parse storage URI.');
        }
        if (! isset($arr['scheme'])) {
            $arr['scheme'] = 'http';
        }
        if (! isset($arr['host'])) {
            throw new Exception(sprintf('Cannot determine host for uri "%s"!', $uri));
        }
        $host = explode('.', $arr['host']);
        $host = array_reverse($host);
        if ($host[1] === 'twitter') { // HUARGH
            $length = 3;
        } else {
            $length = 2;
        }
        while (count($host) > $length) {
            array_pop($host);
        }
        $host[] = $arr['scheme'];
        return implode('.', $host);
    }
    
    /**
     * @param mixed $uri
     * @return mixed
     */
    protected static function _getHostFromURI($uri) {
        $host = parse_url($uri, PHP_URL_HOST);
        $host = strtolower($host ?: '');
        $host = explode('.', $host);
        while (count($host) > 2) {
            $last = array_shift($host);
        }
        $host = implode('.', $host);
        if ($host === 'co.uk' and isset($last)) { // ARGH
            $host = $last . '.' . $host;
        }
        if ($host === 'twitter.com') { // this is why you don't set precedents
            $match = [];
            if (preg_match('~/i/([a-z]+)/~', $uri, $match)) {
                $host = $match[1] . '.' . $host;
            }
        }
        return $host;
    }
    
    /**
     * @param mixed $uri
     * @return mixed
     */
    protected static function _getSchemeFromURI($uri) {
        return parse_url($uri, PHP_URL_SCHEME);
    }
    
    /**
     * @param string $name
     * @return string
     */
    protected static function _hash(string $name): string {
        return sha1($name);
    }
    
    /**
     * @param array<mixed> $options
     * @param mixed $uri
     * @param mixed $data
     * @return string
     */
    protected static function _name(array $options, $uri, $data): string {
        return sprintf('%s %s?%s', $options['method'], $uri, serialize($data));
    }
    
    protected static DOMHelper $dom;
    
    /**
     * @return DOMHelper
     */
    protected static function _DOMHelper(): DOMHelper {
        if (! isset(self::$dom)) {
            self::$dom = new DOMHelper();
        }
        return self::$dom;
    }
    
    protected string $dbName = 'storage';
    
    protected string $tableName = 'default';
    
    protected ?Table $dbmsTable = null;
    
    protected int $now;
    
    /** @var array<mixed> */
    protected array $touchList;
    
    protected int $cleanseTime;
    
    /**
     * @param mixed $storageName
     */
    public function __construct($storageName = null) {
        $this->now = time();
        $this->touchList = [];
        $this->cleanseTime = Seconds::MONTH;
        
        if ($storageName) {
            $this->tableName = $storageName;
        }
        $this->dbmsTable = $this->getDBMSTable();
        
        if (! $this->hasInstalledTable()) {
            $this->install();
            if (! $this->hasInstalledTable()) {
                $this->dbmsTable = null;
            }
        }
    }
    
    /** @phpstan-impure */
    private function hasInstalledTable(): bool {
        return $this->dbmsTable !== null && $this->dbmsTable->tableExists();
    }
    
    /**
     * @return Table
     */
    protected function getDBMSTable(): Table {
        return Manager::getTable($this->dbName, $this->tableName);
    }
    
    /**
     * @return void
     */
    public function install(): void {
        if ($this->dbmsTable) {
            $sqlCols = [
                // 'id' => 'int NOT NULL AUTO_INCREMENT',
                // 'name' => 'CHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',
                'id' => 'CHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL',
                'payload' => 'longtext NOT NULL',
                'create-time' => 'int NOT NULL DEFAULT "0"',
                'modify-time' => 'int NOT NULL DEFAULT "0"',
                'access-time' => 'int NOT NULL DEFAULT "0"'
            ];
            $sqlKeys = [
                'id',
                // ['type' => 'UNIQUE KEY', 'columns' => ['name']],
                'create-time',
                'modify-time',
                'access-time'
            ];
            $options = [ // 'engine' => 'MyISAM', //http://www.sitepoint.com/mysql-mistakes-php-developers/
            ];
            $this->dbmsTable->createTable($sqlCols, $sqlKeys, $options);
        }
    }
    
    /**
     *
     * @param string $name
     * @param int $modifyTime
     * @return boolean
     */
    public function exists(string $name, int $modifyTime): bool {
        $ret = false;
        if ($this->dbmsTable) {
            $sql = sprintf('`id` = "%s" AND `modify-time` >= %d', $this->dbmsTable->escape(self::_hash($name)), $modifyTime);
            $ret = (bool) count($this->dbmsTable->select('id', $sql) ?? []);
        }
        $this->_createLog('exists', $name, $ret);
        
        return $ret;
    }
    
    /**
     *
     * @param string $name
     * @param int $modifyTime
     * @return ?string
     */
    public function retrieve(string $name, int $modifyTime): ?string {
        $ret = null;
        if ($this->dbmsTable) {
            $sql = sprintf('`id` = "%s" AND `modify-time` >= %d', $this->dbmsTable->escape(self::_hash($name)), $modifyTime);
            if ($res = $this->dbmsTable->select('payload', $sql)) {
                $ret = current($res);
            }
        }
        $this->_createLog('retrieve', $name, $ret);
        
        return $ret;
    }
    
    /**
     * @param string $name
     * @param int $modifyTime
     * @param ?DOMDocument $targetDoc
     * @return ?DOMNode
     */
    public function retrieveXML(string $name, int $modifyTime, ?DOMDocument $targetDoc = null): ?DOMNode {
        $ret = null;
        if ($data = $this->retrieve($name, $modifyTime)) {
            $dom = self::_DOMHelper();
            $ret = $dom->parse($data, $targetDoc);
        }
        return $ret;
    }
    
    /**
     *
     * @param string $name
     * @param int $modifyTime
     * @return ?DOMDocument
     */
    public function retrieveDocument(string $name, int $modifyTime): ?DOMDocument {
        $retDoc = null;
        $data = $this->retrieve($name, $modifyTime);
        if ($data !== null) {
            $retDoc = new DOMDocument('1.0', 'UTF-8');
            @$retDoc->loadXML($data, LIBXML_PARSEHUGE);
            if (! $retDoc->documentElement) {
                $retDoc = null;
                
                $this->_createLog('retrieveDocument', $name, false);
                
                $this->delete($name);
                // echo sprintf('"%s" is not a valid Document!', $name) . PHP_EOL;
                // $retDoc->loadXML($data);
                // echo PHP_EOL . $data . PHP_EOL;
            }
        }
        return $retDoc;
    }
    
    /**
     *
     * @param string $name
     * @param int $modifyTime
     * @return mixed
     * @throws Exception
     */
    public function retrieveJSON(string $name, int $modifyTime) {
        $retObject = null;
        $data = $this->retrieve($name, $modifyTime);
        if ($data !== null) {
            @$retObject = json_decode($data, true);
            if ($retObject === null) {
                $this->delete($name);
            }
        }
        return $retObject;
    }
    
    /**
     *
     * @param string $name
     * @return boolean
     */
    public function delete(string $name): bool {
        $ret = false;
        if ($this->dbmsTable) {
            $ret = ($this->dbmsTable->delete(self::_hash($name)) ?? 0) > 0;
        }
        $this->_createLog('delete', $name, $ret);
        
        return $ret;
    }
    
    /**
     *
     * @param string $name
     * @param string $payload
     * @param int $modifyTime
     * @return boolean
     */
    public function store(string $name, string $payload, int $modifyTime): bool {
        $ret = false;
        
        if ($this->dbmsTable) {
            $update = [];
            $update['payload'] = $payload;
            $update['modify-time'] = $modifyTime;
            $update['access-time'] = $this->now;
            
            $insert = $update;
            $insert['id'] = self::_hash($name);
            $insert['create-time'] = $this->now;
            
            $ret = (bool) $this->dbmsTable->insert($insert, $update);
            $this->_createLog('store', $name, $ret);
        }
        
        return $ret;
    }
    
    /**
     *
     * @param string $name
     * @param DOMNode $dataNode
     * @param int $modifyTime
     * @return boolean
     */
    public function storeXML(string $name, DOMNode $dataNode, int $modifyTime): bool {
        $dom = self::_DOMHelper();
        return $this->store($name, $dom->stringify($dataNode), $modifyTime);
    }
    
    /**
     *
     * @param string $name
     * @param DOMDocument $dataDoc
     * @param int $modifyTime
     * @return boolean
     */
    public function storeDocument(string $name, DOMDocument $dataDoc, int $modifyTime): bool {
        $payload = $dataDoc->saveXML();
        return $dataDoc->documentElement !== null && $payload !== false && $this->store($name, $payload, $modifyTime);
    }
    
    /**
     *
     * @param string $name
     * @param mixed $dataObject
     * @param int $modifyTime
     * @return boolean
     */
    public function storeJSON(string $name, $dataObject, int $modifyTime): bool {
        $payload = json_encode($dataObject);
        return $payload !== false && $this->store($name, $payload, $modifyTime);
    }
    
    /**
     * @param int $id
     * @return void
     */
    protected function touch(int $id) {
        if ($id) {
            $this->touchList[$id] = $id;
            // $arr = [];
            // $arr['access-time'] = $this->now;
            // $this->dbmsTable->update($arr, $id);
        }
    }
    
    /**
     * @return void
     */
    public function sendTouch() {
        if ($this->touchList) {
            $arr = [];
            $arr['access-time'] = $this->now;
            $dbmsTable = $this->getDBMSTable();
            $dbmsTable->update($arr, $this->touchList);
            $this->touchList = [];
        }
    }
    
    /**
     * @return void
     */
    public function cleanse() {
        if ($this->dbmsTable) {
            $this->dbmsTable->optimize();
        }
    }
    
    /**
     * @return bool
     */
    public function cron(): bool {
        $this->cleanse();
        return true;
    }
    
    /**
     * @return void
     */
    public function __destruct() {
        if (self::getTouchOnExit()) {
            $this->sendTouch();
        }
    }
    
    /**
     * @param mixed $method
     * @param mixed $name
     * @param mixed $ret
     * @return void
     */
    protected function _createLog($method, $name, $ret) {
        if (self::getLogEnabled()) {
            $logFile = sprintf('%s%s.log', self::getLogDirectory(), FileSystem::filenameSanitize($this->tableName));
            $ret = $ret ? 'OK' : 'FAIL';
            $log = sprintf('[%s] %s: %s %s (%s)%s', date(DateTimeFormatter::FORMAT_DATETIME), $ret, $method, self::_hash($name), $name, PHP_EOL);
            if ($handle = fopen($logFile, 'ab')) {
                fwrite($handle, $log);
                fclose($handle);
            }
        }
    }
}
