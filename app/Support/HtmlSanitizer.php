<?php

namespace App\Support;

use HTMLPurifier;
use HTMLPurifier_Config;

final class HtmlSanitizer
{
    private static ?HTMLPurifier $purifier = null;

    public static function clean(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return self::purifier()->purify($html);
    }

    private static function purifier(): HTMLPurifier
    {
        if (self::$purifier !== null) {
            return self::$purifier;
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('HTML.Allowed', 'p,br,b,strong,i,em,u,ul,ol,li,a[href|title|target],span,div,h1,h2,h3,h4,h5,h6,blockquote,img[src|alt|width|height],table,thead,tbody,tr,th,td');
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('URI.AllowedSchemes', [
            'http' => true,
            'https' => true,
            'mailto' => true,
            'data' => true,
        ]);

        self::$purifier = new HTMLPurifier($config);

        return self::$purifier;
    }
}
