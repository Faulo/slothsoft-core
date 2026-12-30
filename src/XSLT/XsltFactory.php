<?php
declare(strict_types = 1);

namespace Slothsoft\Core\XSLT;

use DomainException;
use DOMDocument;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\XSLT\Adapters\AdapterInterface;
use Slothsoft\Core\XSLT\Adapters\CliAdapter;
use Slothsoft\Core\XSLT\Adapters\SaxonProcessorAdapter;
use Slothsoft\Core\XSLT\Adapters\XsltProcessorAdapter;
use Slothsoft\Core\XSLT\Inputs\DocumentInput;
use Slothsoft\Core\XSLT\Inputs\FileInput;
use Slothsoft\Core\XSLT\Inputs\InputInterface;
use SplFileInfo;

/**
 * Factory and configuration registry for XSLT processor adapters and inputs.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 */
final class XsltFactory {
    
    const PROCESSOR_PHP = 'php';
    
    const PROCESSOR_LIBXML = 'libxml';
    
    const PROCESSOR_EXSELT = 'exselt';
    
    const PROCESSOR_SAXON8 = 'saxon8';
    
    const PROCESSOR_SAXON9 = 'saxon9';
    
    const PROCESSOR_SAXONC = 'saxonc';
    
    // processor-specific stuff
    const PROCESSOR_LIBXML_ARGS = '%2$s %1$s >%3$s';
    
    const PROCESSOR_EXSELT_ARGS = '-xml:%1$s -xsl:%2$s -o:%3$s';
    
    const PROCESSOR_SAXON8_ARGS = '-s %1$s -o %3$s %2$s';
    
    const PROCESSOR_SAXON9_ARGS = '%1$s -xsl:%2$s -o:%3$s';
    
    /** @var array<mixed> */
    private static array $versionMapping = [
        '1.0' => self::PROCESSOR_PHP
    ];
    
    /** @var array<mixed> */
    private static array $processorConfiguration = [
        self::PROCESSOR_PHP => [],
        self::PROCESSOR_LIBXML => [
            'path' => ''
        ],
        self::PROCESSOR_EXSELT => [
            'path' => ''
        ],
        self::PROCESSOR_SAXON8 => [
            'path' => ''
        ],
        self::PROCESSOR_SAXON9 => [
            'path' => ''
        ],
        self::PROCESSOR_SAXONC => []
    ];
    
    /**
     * @return void
     */
    public static function setProcessorForVersion(string $xsltVersion, string $processorId) {
        self::assertIsValidProcessor($processorId);
        self::$versionMapping[$xsltVersion] = $processorId;
    }
    
    public static function getProcessorForVersion(string $xsltVersion): string {
        self::assertIsValidVersion($xsltVersion);
        return self::$versionMapping[$xsltVersion];
    }
    
    /**
     * @param array<mixed> $config
     * @return void
     */
    public static function setConfigurationForProcessor(string $processorId, array $config) {
        self::assertIsValidProcessor($processorId);
        self::$processorConfiguration[$processorId] = $config;
    }
    
    /**
     * @return array<mixed>
     */
    public static function getConfigurationForProcessor(string $processorId): array {
        self::assertIsValidProcessor($processorId);
        return self::$processorConfiguration[$processorId];
    }
    
    /** @return void */
    private static function assertIsValidVersion(string $xsltVersion) {
        if (! isset(self::$versionMapping[$xsltVersion])) {
            throw new DomainException("XSLT version '$xsltVersion' is not supported by this implementation by default, you may enable it via XsltFactry:setProcessorForVersion.");
        }
    }
    
    /** @return void */
    private static function assertIsValidProcessor(string $processorId) {
        if (! isset(self::$processorConfiguration[$processorId])) {
            throw new DomainException("XSLT processor '$processorId' is not supported by this implementation.");
        }
    }
    
    /**
     * @throws DomainException
     */
    public static function createAdapter(float $xsltVersion): AdapterInterface {
        $xsltVersion = sprintf('%1.1f', $xsltVersion);
        $processorId = self::getProcessorForVersion($xsltVersion);
        $config = self::getConfigurationForProcessor($processorId);
        
        return match ($processorId) {
            self::PROCESSOR_PHP => new XsltProcessorAdapter(),
            self::PROCESSOR_LIBXML => new CliAdapter($config['path'], self::PROCESSOR_LIBXML_ARGS),
            self::PROCESSOR_EXSELT => new CliAdapter($config['path'], self::PROCESSOR_EXSELT_ARGS),
            self::PROCESSOR_SAXON8 => new CliAdapter($config['path'], self::PROCESSOR_SAXON8_ARGS),
            self::PROCESSOR_SAXON9 => new CliAdapter($config['path'], self::PROCESSOR_SAXON9_ARGS),
            self::PROCESSOR_SAXONC => new SaxonProcessorAdapter(),
            default => throw new DomainException("XSLT processor '$processorId' is not supported by this implementation.")
        };
    }
    
    /**
     * @throws DomainException
     */
    public static function createInput(mixed $input): InputInterface {
        return match (true) {
            is_string($input) => new FileInput(FileInfoFactory::createFromPath($input)),
            $input instanceof DOMDocument => new DocumentInput($input),
            $input instanceof DOMWriterInterface => new DocumentInput($input->toDocument()),
            $input instanceof SplFileInfo => new FileInput($input),
            $input instanceof FileWriterInterface => new FileInput($input->toFile()),
            is_object($input) => throw new DomainException("input class not supported: " . $input::class),
            default => throw new DomainException("input type not supported: " . gettype($input))
        };
    }
}
