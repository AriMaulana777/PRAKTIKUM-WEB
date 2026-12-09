<?php

namespace App\Livewire\Concerns;

/**
 * Pesan sesaat di dalam komponen (tanpa redirect). Memakai session()->now() sehingga
 * pesan tampil sekali pada render ini dan tidak "menempel" ke halaman berikutnya.
 */
trait Notifies
{
    protected function notify(string $type, string $message): void
    {
        session()->now('flash_'.$type, $message);
    }
}
