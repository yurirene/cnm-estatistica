<?php

namespace App\Helpers;

class BootstrapHelper
{

    public static function badge(string $cor, string $texto, bool $pill = false)
    {
        return '<span class="badge ' . ($pill ? 'badge-pill' : '') . ' badge-' . e($cor) . '">' . e($texto) . '</span>';
    }

    public static function buttonModal(string $cor, string $texto, string $idModal)
    {
        return '<button type="button" class="btn btn-' . e($cor) . '" data-toggle="modal" data-target="#' . e($idModal) . '">'
            . e($texto)
            . '</button>';
    }

    public static function buttonLink(string $cor, string $texto, string $link, bool $new = false)
    {
        return '<a href="' . e($link) . '"' . ($new ? ' target="_blank" rel="noopener noreferrer"' : '')
            . ' class="btn btn-sm btn-' . e($cor) . '"> ' . e($texto) . ' </a>';
    }

}
