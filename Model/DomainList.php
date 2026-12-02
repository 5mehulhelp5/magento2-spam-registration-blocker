<?php
declare(strict_types=1);

namespace Mconnect\SpamRegistrationBlocker\Model;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader;

class DomainList
{
    private const MODULE = 'Mconnect_SpamRegistrationBlocker';
    private const FILE = 'disposable_domains.txt';

    /** @var Reader */
    private $moduleReader;

    /** @var File */
    private $file;

    /** @var Config */
    private $config;

    /** @var array<string, bool>|null */
    private $bundled;

    public function __construct(Reader $moduleReader, File $file, Config $config)
    {
        $this->moduleReader = $moduleReader;
        $this->file = $file;
        $this->config = $config;
    }

    public static function extractDomain(string $email): string
    {
        $email = strtolower(trim($email));
        $at = strrpos($email, '@');
        if ($at === false) {
            return '';
        }
        return rtrim(substr($email, $at + 1), '.');
    }

    /**
     * True when the domain (or a parent domain) is on the bundled list or the extra list,
     * and not on the allow list.
     */
    public function isDisposable(string $domain, ?int $storeId = null): bool
    {
        $domain = strtolower(trim($domain));
        if ($domain === '') {
            return false;
        }
        $candidates = $this->candidates($domain);
        $allow = $this->parse($this->config->getAllowDomains($storeId));
        foreach ($candidates as $candidate) {
            if (isset($allow[$candidate])) {
                return false;
            }
        }
        $block = $this->getBundled() + $this->parse($this->config->getExtraDomains($storeId));
        foreach ($candidates as $candidate) {
            if (isset($block[$candidate])) {
                return true;
            }
        }
        return false;
    }

    /**
     * @return array<string, bool>
     */
    public function getBundled(): array
    {
        if ($this->bundled === null) {
            $this->bundled = [];
            $path = $this->moduleReader->getModuleDir(Dir::MODULE_ETC_DIR, self::MODULE) . '/' . self::FILE;
            if ($this->file->isExists($path)) {
                $this->bundled = $this->parse((string)$this->file->fileGetContents($path));
            }
        }
        return $this->bundled;
    }

    /**
     * @return array<string, bool>
     */
    private function parse(string $text): array
    {
        $result = [];
        foreach (preg_split('/\r\n|\r|\n|,|;/', $text) ?: [] as $line) {
            $line = strtolower(trim($line));
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            $line = ltrim($line, '@.');
            if ($line !== '') {
                $result[$line] = true;
            }
        }
        return $result;
    }

    /**
     * "a.b.example.com" gives ["a.b.example.com", "b.example.com", "example.com"].
     *
     * @return string[]
     */
    private function candidates(string $domain): array
    {
        $labels = explode('.', $domain);
        $result = [];
        $count = count($labels);
        for ($i = 0; $i < $count - 1; $i++) {
            $result[] = implode('.', array_slice($labels, $i));
        }
        return $result ?: [$domain];
    }
}
