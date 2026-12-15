<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class EliminarImagenes implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @var array<int, int> */
    public array $backoff = [10, 60];

    /**
     * @param  array<int, string>  $rutas  Rutas en el disco public.
     */
    public function __construct(public array $rutas) {}

    public function handle(): void
    {
        Storage::disk('public')->delete($this->rutas);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('No se pudieron eliminar imágenes', [
            'rutas' => $this->rutas,
            'error' => $exception?->getMessage(),
        ]);
    }
}
