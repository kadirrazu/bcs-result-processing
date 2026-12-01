<?php

namespace App\Enums;

enum DecodeCredentialRole: string
{
    case Chairman = 'chairman';
    case Member = 'member';
    case ItRepresentative = 'it_representative';

    public function label(): string
    {
        return match ($this) {
            self::Chairman => 'Chairman',
            self::Member => 'Member',
            self::ItRepresentative => 'IT Representative',
        };
    }
}
