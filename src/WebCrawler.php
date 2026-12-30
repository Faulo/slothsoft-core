<?php
declare(strict_types = 1);

namespace Slothsoft\Core;

use DOMXPath;

/**
 * Small legacy crawler that follows same-domain links through Storage-backed requests.
 *
 * @author Daniel Schulz
 * @since 2017-12-28
 * @deprecated Included for historical compatibility only. This API is out of support and should not be used in new code.
 */
final class WebCrawler {
    
    /** @var int */
    public $maxDepth = 0;
    
    /** @var int */
    public $maxDocs = 1;
    
    /** @var int */
    public $maxTime = 0;
    
    /** @var string */
    protected $url;
    
    /** @var array<mixed> */
    protected $linkList;
    
    /** @var array<mixed> */
    protected $errorList;
    
    /**
     * @param mixed $url
     */
    public function __construct($url) {
        $this->url = $url;
        $this->linkList = [];
        $this->errorList = [];
    }
    
    /**
     * @return string
     */
    public function crawl(): string {
        $href = $this->buildURL('', $this->url);
        $this->crawlURL($href);
        
        asort($this->linkList);
        
        $ret = [];
        $ret[] = $this->url;
        $ret[] = '';
        foreach ($this->linkList as $url => $res) {
            $ret[] = $res
                ?: sprintf('SKIP	wrong domain	%s', $url);
        }
        return implode(PHP_EOL, $ret);
    }
    
    /**
     * @param mixed $url
     * @param mixed $depth
     * @param mixed $parentUrl
     * @return void
     */
    protected function crawlURL($url, $depth = 0, $parentUrl = '') {
        if (! isset($this->linkList[$url])) {
            switch (true) {
                case count($this->linkList) >= $this->maxDocs:
                    $this->linkList[$url] = sprintf('SKIP	maxDocs	%s', $url);
                    break;
                case $depth > $this->maxDepth:
                    $this->linkList[$url] = sprintf('SKIP	maxDepth	%s', $url);
                    break;
                /*
                 * case $doc = \Storage::loadExternalDocument($url, $this->maxTime, null, ['followRedirects' => false]):
                 * $this->linkList[$url] = sprintf('OK document %s', $url);
                 * //my_dump($this->linkList);die();
                 *
                 * $xpath = new \DOMXPath($doc);
                 * $nodeList = $xpath->evaluate('//@href');
                 * foreach ($nodeList as $node) {
                 * $href = $xpath->evaluate('string(.)', $node);
                 * $href = $this->buildURL($href, $url);
                 * if (strlen($href)) {
                 * $this->crawlURL($href, $depth + 1, $url);
                 * }
                 * }
                 *
                 * break;
                 * //
                 */
                case $header = Storage::loadExternalHeader($url, $this->maxTime, null, [
                    'followRedirects' => false
                ]):
                    $this->linkList[$url] = sprintf('OK	header		%s', $url);
                    if ($header['status'] === 200) {
                        if (str_starts_with($header['content-type'], 'text/html') or str_starts_with($header['content-type'], 'application/xhtml+xml')) {
                            if ($doc = Storage::loadExternalDocument($url, $this->maxTime, null, [
                                'followRedirects' => false
                            ])) {
                                $this->linkList[$url] = sprintf('OK	document	%s', $url);
                                // my_dump($this->linkList);die();
                                
                                $xpath = new DOMXPath($doc);
                                $nodeList = $xpath->evaluate('//@href');
                                foreach ($nodeList as $node) {
                                    $href = $xpath->evaluate('string(.)', $node);
                                    $href = $this->buildURL($href, $url);
                                    if (strlen($href)) {
                                        $this->crawlURL($href, $depth + 1, $url);
                                    }
                                }
                            }
                        }
                    } else {
                        $this->linkList[$url] = sprintf('ERROR	not found	%s%s	ref URL:	%s', $url, PHP_EOL, $parentUrl);
                        if (isset($header['location'])) {
                            $this->linkList[$url] = sprintf('ERROR	redirect	%s%s	ref URL:	%s', $url, PHP_EOL, $parentUrl);
                        }
                    }
                    break;
                default:
                    $this->linkList[$url] = sprintf('ERROR	not found	%s%s	ref URL:	%s', $url, PHP_EOL, $parentUrl);
                    break;
            }
        }
    }
    
    /**
     * @param mixed $url
     * @param mixed $parentUrl
     * @return mixed
     */
    protected function buildURL($url, $parentUrl = '') {
        $success = true;
        
        $url = preg_replace('/\?.*/', '', $url);
        $data = parse_url($url);
        if ($data === false) {
            return false;
        }
        $parentData = parse_url($parentUrl);
        if ($parentData === false) {
            return false;
        }
        $parentData += ['scheme' => '', 'host' => ''];
        if (! isset($parentData['path'])) {
            $parentData['path'] = '';
        }
        
        if (isset($data['scheme'])) {
            if ($data['scheme'] !== $parentData['scheme']) {
                $success = false;
            }
        } else {
            $data['scheme'] = $parentData['scheme'];
        }
        if (isset($data['host'])) {
            if ($data['host'] !== $parentData['host']) {
                $success = false;
            }
        } else {
            $data['host'] = $parentData['host'];
        }
        if (isset($data['path'])) {
            // my_dump([$data['path'], $parentData['path']]);
            if (! str_starts_with($data['path'], '/')) {
                if (strlen($parentData['path'])) {
                    $path = explode('/', $parentData['path']);
                    $val = array_pop($path);
                    $path[] = '';
                    $parentData['path'] = implode('/', $path);
                }
                $data['path'] = $parentData['path'] . $data['path'];
                // echo $data['path'] . PHP_EOL;
            }
        } else {
            $data['path'] = $parentData['path'];
        }
        if (strlen($data['path'])) {
            $path = $data['path'];
            $path = explode('/', $path);
            $newPath = [];
            foreach ($path as $val) {
                switch ($val) {
                    case '.':
                        break;
                    case '..':
                        array_pop($newPath);
                        break;
                    default:
                        if (strlen($val) or implode('', $newPath) !== '') {
                            $newPath[] = $val;
                        }
                        break;
                }
            }
            $path = $newPath;
            // $path = array_filter($path, 'strlen');
            $path = '/' . implode('/', $path);
            $data['path'] = $path;
        }
        // $data['path'] = str_replace('/./', '/', $data['path']);
        // $data['path'] = preg_replace('/\/[^\/]+\/\.\.\//', '/', $data['path']);
        
        switch ($data['scheme']) {
            case 'javascript':
            case 'mailto':
                $ret = $url;
                $success = false;
                break;
            default:
                $ret = sprintf('%s://%s%s', $data['scheme'], $data['host'], $data['path']);
                break;
        }
        if (! isset($this->linkList[$ret])) {
            $this->linkList[$ret] = null;
        }
        return $success
            ? $ret
            : '';
    }
}
