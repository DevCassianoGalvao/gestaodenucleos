<?php

/** Ícones do sistema (Phosphor Icons, licença MIT), servidos de um único arquivo em public/assets/icones.svg. */
class Icone
{
    public static function url(): string
    {
        static $url = null;
        return $url ??= APP_URL . '/public/assets/icones.svg?v=' . filemtime(ROOT_PATH . '/public/assets/icones.svg');
    }

    public static function svg(string $nome, string $classe = ''): string
    {
        return '<svg class="ic' . ($classe ? ' ' . Security::esc($classe) : '') . '" aria-hidden="true" focusable="false"><use href="'
            . Security::esc(self::url()) . '#' . Security::esc($nome) . '"></use></svg>';
    }
}
