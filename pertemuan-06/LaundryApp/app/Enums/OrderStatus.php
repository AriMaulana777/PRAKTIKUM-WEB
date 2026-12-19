<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Received = 'received';
    case Processing = 'in_process';
    case Ready = 'ready';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Diterima',
            self::Processing => 'Diproses',
            self::Ready => 'Siap Diambil',
            self::Completed => 'Selesai',
            self::Cancelled => 'Dibatalkan',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Received => 'gray',
            self::Processing => 'blue',
            self::Ready => 'green',
            self::Completed => 'slate',
            self::Cancelled => 'red',
        };
    }
}
