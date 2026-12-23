<?php

/** Frases com número na concordância certa: "1 aula", "3 aulas". */
class Texto
{
    public static function qtd(int $n, string $um, string $varios): string
    {
        return $n . ' ' . ($n === 1 ? $um : $varios);
    }
}
