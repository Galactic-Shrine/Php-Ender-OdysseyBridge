<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\OdysseyBridge;

use GalacticShrine\Odyssey\Exception\SecurityException;
use GalacticShrine\Odyssey\Exception\TemplateException;
use GalacticShrine\Odyssey\Loader\FilesystemLoader;
use GalacticShrine\Odyssey\Loader\LoaderInterface;

/** Resolves the entire template tree against one immutable site and theme selection. */
final readonly class ThemeLoader implements LoaderInterface
{
    private string $Root;
    private FilesystemLoader $Files;

    public function __construct(string $Directory, private ThemeContext $Context)
    {
        $Root = realpath($Directory);
        if ($Root === false || !is_dir($Root)) {
            throw new TemplateException('The site template directory does not exist.');
        }
        $this->Root = $Root;
        $this->Files = new FilesystemLoader($Root);
        foreach ($Context->Priority() as $Theme) {
            if (!$this->Exists('Themes/' . $Theme, Directory: true)) {
                throw new TemplateException('The configured theme directory does not exist: ' . $Theme);
            }
        }
    }

    public function GetSource(string $Name): string
    {
        if (preg_match('~\A[A-Za-z0-9_][A-Za-z0-9_.-]*(?:/[A-Za-z0-9_][A-Za-z0-9_.-]*)*\z~D', $Name) !== 1) {
            throw new SecurityException('Unsafe Odyssey template name.');
        }
        $Extension = pathinfo($Name, PATHINFO_EXTENSION);
        if ($Extension === '') {
            $Name .= '.odyssey';
        } elseif ($Extension !== 'odyssey') {
            throw new SecurityException('Only .odyssey templates can be rendered with a theme.');
        }

        $ProjectOnly = str_starts_with($Name, 'Project/');
        if ($ProjectOnly) {
            $Name = substr($Name, strlen('Project/'));
        }
        $Category = strstr($Name, '/', true);
        if ($Category === 'Views') {
            if (!str_starts_with($Name, 'Views/' . $this->Context->Site . '/')) {
                throw new SecurityException('This template belongs to a different site.');
            }
            $Canonical = $Name;
        } elseif (in_array($Category, ['Layouts', 'Library', 'Errors'], true)) {
            $Canonical = $Name;
        } elseif (in_array($Category, ['Themes', 'Project'], true)) {
            throw new SecurityException('This is not a public Odyssey template namespace.');
        } else {
            $Canonical = 'Views/' . $this->Context->Site . '/' . $Name;
        }
        $Paths = [];
        if (!$ProjectOnly && $Category !== 'Errors') {
            foreach ($this->Context->Priority() as $Theme) {
                $Paths[] = 'Themes/' . $Theme . '/' . $Canonical;
            }
        }
        foreach (array_unique([...$Paths, $Canonical, $Name]) as $Path) {
            if ($this->Exists($Path)) {
                return @$this->Files->GetSource($Path);
            }
        }
        throw new TemplateException('Odyssey template not found for this site: ' . $Name);
    }

    /** Only an absent entry can fall through. A present invalid override is an error. */
    private function Exists(string $Relative, bool $Directory = false): bool
    {
        $Path = $this->Root;
        foreach (explode('/', $Relative) as $Part) {
            $Entries = is_dir($Path) && is_readable($Path) ? @scandir($Path, SCANDIR_SORT_NONE) : false;
            if ($Entries === false) {
                throw new TemplateException('Odyssey template directory is unreadable: ' . $Relative);
            }
            if (!in_array($Part, $Entries, true)) {
                foreach ($Entries as $Entry) {
                    if (strcasecmp($Entry, $Part) === 0) {
                        throw new TemplateException('Odyssey template path has incorrect letter case: ' . $Relative);
                    }
                }
                return false;
            }
            $Path = rtrim($Path, '/\\') . DIRECTORY_SEPARATOR . $Part;
            clearstatcache(true, $Path);
            if (is_link($Path) || realpath($Path) !== $Path) {
                throw new SecurityException('Linked Odyssey template paths are not supported: ' . $Relative);
            }
        }
        if (!is_readable($Path) || !($Directory ? is_dir($Path) : is_file($Path))) {
            throw new TemplateException('Odyssey template path is invalid or unreadable: ' . $Relative);
        }
        return true;
    }
}
