<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\OdysseyBridge;

use GalacticShrine\Odyssey\Exception\TemplateException;

/** Immutable site-owned theme policy and active selection. */
final readonly class ThemeContext
{
    /** @param list<string> $Themes */
    public function __construct(
        public string $Site,
        public array $Themes,
        public ?string $Default = null,
        public ?string $Selected = null,
    ) {
        self::AssertName($Site);
        if (!array_is_list($Themes)) {
            throw new TemplateException('Selectable themes must be a list of directory names.');
        }
        $Names = [];
        foreach ($Themes as $Theme) {
            self::AssertName($Theme);
            $Folded = strtolower($Theme);
            if (isset($Names[$Folded])) {
                throw new TemplateException('Selectable theme names must be distinct.');
            }
            $Names[$Folded] = true;
        }
        foreach ([$Default, $Selected] as $Theme) {
            if ($Theme !== null && !in_array($Theme, $Themes, true)) {
                throw new TemplateException('The theme is not selectable for this site.');
            }
        }
    }

    /** @return list<string> */
    public function Priority(): array
    {
        if ($this->Selected === null || $this->Selected === $this->Default) {
            return $this->Default === null ? [] : [$this->Default];
        }
        return $this->Default === null ? [$this->Selected] : [$this->Selected, $this->Default];
    }

    private static function AssertName(mixed $Name): void
    {
        if (!is_string($Name) || preg_match('/\A[A-Z][A-Za-z0-9]{0,63}\z/D', $Name) !== 1) {
            throw new TemplateException('Site and theme directory names must use PascalCase.');
        }
    }
}
