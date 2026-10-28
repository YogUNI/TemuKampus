<?php

namespace App\Enums;

enum FormFieldType: string
{
    case Text = 'text';
    case Textarea = 'textarea';
    case Select = 'select';
    case Radio = 'radio';
    case Checkbox = 'checkbox';
    case Number = 'number';

    public function label(): string
    {
        return match ($this) {
            self::Text => 'Teks',
            self::Textarea => 'Teks panjang',
            self::Select => 'Pilihan',
            self::Radio => 'Pilihan tunggal',
            self::Checkbox => 'Kotak centang',
            self::Number => 'Angka',
        };
    }

    /**
     * Apakah tipe ini memerlukan daftar `options`.
     */
    public function needsOptions(): bool
    {
        return in_array($this, [self::Select, self::Radio, self::Checkbox], true);
    }
}
