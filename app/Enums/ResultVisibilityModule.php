<?php

namespace App\Enums;

enum ResultVisibilityModule: string
{
    case WrittenFinal = 'written-final';
    case CadreDisposition = 'cadre-disposition';

    public const MASK = '****';

    public function column(): string
    {
        return match ($this) {
            self::WrittenFinal => 'written_final_decoded',
            self::CadreDisposition => 'cadre_disposition_decoded',
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::WrittenFinal => 'Written Final Result',
            self::CadreDisposition => 'A7 — Result Disposition / Publication Control',
        };
    }

    public function workspaceRoute(): string
    {
        return match ($this) {
            self::WrittenFinal => 'written.index',
            self::CadreDisposition => 'allocation.index',
        };
    }
}
