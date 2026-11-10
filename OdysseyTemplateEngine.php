<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\OdysseyBridge;

use GalacticShrine\Ender\Template\TemplateEngineInterface;
use GalacticShrine\Odyssey\Environment\Environment;

/** Optional adapter: the Ender components never depend on Odyssey. */
final readonly class OdysseyTemplateEngine implements TemplateEngineInterface
{
    public function __construct(private Environment $Environment) {}

    public function Render(string $Template, array $Variables = []): string
    {
        return $this->Environment->Render($Template, $Variables);
    }
}
