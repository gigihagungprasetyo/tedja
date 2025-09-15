<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MovePrivateFilesToPublic extends Command
{
    protected $signature = 'files:force-move-private';
    protected $description = 'Force move ALL files from private to public root and fix DB paths';

    public function handle()
    {
        $models = [
            [\App\Models\House::class, ['thumbnail', 'photo']],
            [\App\Models\MortgageRequest::class, ['document']],
            [\App\Models\User::class, ['photo']],
            // Tambahkan model lain kalau ada
        ];

        foreach ($models as [$model, $fields]) {
            $records = $model::all();

            foreach ($records as $record) {
                foreach ($fields as $field) {
                    $oldPath = $record->$field;

                    if ($oldPath && Storage::disk('local')->exists($oldPath)) {
                        // Ambil nama file saja
                        $filename = basename($oldPath);

                        // Kalau sudah ada di public, rename otomatis
                        $newPath = $filename;
                        if (Storage::disk('public')->exists($newPath)) {
                            $newPath = Str::random(8) . '_' . $filename;
                        }

                        // Pindahkan file dari private ke public root
                        Storage::disk('public')->put($newPath, Storage::disk('local')->get($oldPath));

                        // Update database
                        $record->$field = $newPath;
                        $record->save();

                        // Hapus file lama
                        Storage::disk('local')->delete($oldPath);

                        $this->info("Moved: {$oldPath} -> {$newPath}");
                    }
                }
            }
        }

        $this->info('✅ Semua file dari private berhasil dipindahkan ke public root.');
    }
}