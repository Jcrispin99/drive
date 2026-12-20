<?php

namespace App;

enum Plan: string
{
    case Trial = 'trial';
    case Basic = 'basic';

    public function label(): string
    {
        return match ($this) {
            self::Trial => 'Prueba gratis',
            self::Basic => 'Básico',
        };
    }
}
