<?php

namespace App\Enums;

enum ItemStatus: string
{
    case Received = 'received';
    case Washing = 'washing';
    case Drying = 'drying';
    case Ironing = 'ironing';
    case Finishing = 'finishing';
    case QualityCheck = 'quality_check';
    case Ready = 'ready';
    case Problem = 'problem';

    public function label(): string
    {
        return match ($this) {
            self::Received => 'Diterima',
            self::Washing => 'Cuci',
            self::Drying => 'Pengeringan',
            self::Ironing => 'Setrika',
            self::Finishing => 'Finishing',
            self::QualityCheck => 'QC',
            self::Ready => 'Siap',
            self::Problem => 'Bermasalah',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Received => 'gray',
            self::Washing, self::Drying, self::Ironing, self::Finishing => 'blue',
            self::QualityCheck => 'yellow',
            self::Ready => 'green',
            self::Problem => 'red',
        };
    }

    /** Urutan tahap produksi sebelum siap (Ready hanya dicapai lewat QC). */
    public static function flow(): array
    {
        return [
            self::Received, self::Washing, self::Drying,
            self::Ironing, self::Finishing, self::QualityCheck,
        ];
    }

    /**
     * Aturan transisi:
     * - Ready adalah status akhir dan hanya bisa dicapai dari QC.
     * - Problem bisa dari tahap mana pun (kecuali Ready) dan kembali ke tahap produksi.
     * - Maju boleh melompati tahap (mis. "Setrika saja" langsung ke Setrika).
     * - Dari QC boleh mundur untuk pengerjaan ulang.
     */
    public function canMoveTo(self $to): bool
    {
        if ($this === $to || $this === self::Ready) {
            return false;
        }
        if ($to === self::Problem) {
            return true;
        }
        if ($to === self::Ready) {
            return $this === self::QualityCheck;
        }
        if ($this === self::Problem) {
            return true;
        }

        $flow = self::flow();
        $from = array_search($this, $flow, true);
        $target = array_search($to, $flow, true);

        if ($target > $from) {
            return true;
        }

        return $this === self::QualityCheck; // rework
    }

    /** @return array<int, self> */
    public function allowedNext(): array
    {
        return array_values(array_filter(self::cases(), fn (self $c) => $this->canMoveTo($c)));
    }
}
