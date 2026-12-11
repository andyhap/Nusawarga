<?php

namespace App\Domain\Shared\Html;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Sanitasi HTML berbasis allowlist ketat (docs/system-design/security.md §4)
 * untuk templat surat dan pengumuman.
 */
final class HtmlSanitizer
{
    private HTMLPurifier $purifier;

    public function __construct()
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Core.Encoding', 'UTF-8');
        $config->set('Cache.DefinitionImpl', null);
        $config->set('HTML.Doctype', 'HTML 4.01 Transitional');
        $config->set(
            'HTML.Allowed',
            'p[style],br,strong,em,u,ol,ul,li,table,thead,tbody,tr,td,th,h3,h4,span[style]',
        );
        $config->set('CSS.AllowedProperties', ['text-align']);
        $config->set('URI.DisableExternal', true);
        $config->set('URI.DisableExternalResources', true);
        $config->set('Attr.AllowedFrameTargets', []);
        $config->set('AutoFormat.RemoveEmpty', false);

        $this->purifier = new HTMLPurifier($config);
    }

    public function sanitize(string $html): string
    {
        return trim($this->purifier->purify($html));
    }
}
