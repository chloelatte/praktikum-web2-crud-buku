<?php

namespace App\Console\Commands;

use App\Models\Buku;
use App\Models\Galeri;
use App\Services\CloudinaryService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

#[Signature('app:migrate-images-to-cloudinary')]
#[Description('Migrasikan gambar buku dan galeri ke Cloudinary')]
class MigrateImagesToCloudinary extends Command
{
    public function handle(CloudinaryService $cloudinary): int
    {
        $this->info('Memulai migrasi gambar ke Cloudinary...');
        $this->newLine();

        $success = 0;
        $failed = 0;
        $skipped = 0;

        // Migrasi cover buku
        $bukus = Buku::whereNotNull('cover')
            ->whereNull('cover_public_id')
            ->get();

        foreach ($bukus as $buku) {
            $this->line("Memproses cover buku: {$buku->judul}");

            $path = $buku->cover;

            if (Str::startsWith($path, ['http://', 'https://'])) {
                $this->warn('Dilewati: gambar sudah berupa URL.');
                $skipped++;
                continue;
            }

            if (!Storage::disk('public')->exists($path)) {
                $this->error("File tidak ditemukan: {$path}");
                $failed++;
                continue;
            }

            try {
                $result = $cloudinary->upload(
                    Storage::disk('public')->path($path),
                    'covers'
                );

                $buku->update([
                    'cover' => $result['url'],
                    'cover_public_id' => $result['public_id'],
                ]);

                $this->info('Berhasil diunggah.');
                $success++;
            } catch (Throwable $e) {
                $this->error("Gagal: {$e->getMessage()}");
                $failed++;
            }
        }

        // Migrasi foto galeri
        $galeris = Galeri::whereNotNull('foto')
            ->whereNull('foto_public_id')
            ->get();

        foreach ($galeris as $galeri) {
            $this->line("Memproses foto galeri: {$galeri->nama_galeri}");

            $path = $galeri->foto;

            if (Str::startsWith($path, ['http://', 'https://'])) {
                $this->warn('Dilewati: gambar sudah berupa URL.');
                $skipped++;
                continue;
            }

            if (!Storage::disk('public')->exists($path)) {
                $this->error("File tidak ditemukan: {$path}");
                $failed++;
                continue;
            }

            try {
                $result = $cloudinary->upload(
                    Storage::disk('public')->path($path),
                    'galeri'
                );

                $galeri->update([
                    'foto' => $result['url'],
                    'foto_public_id' => $result['public_id'],
                ]);

                $this->info('Berhasil diunggah.');
                $success++;
            } catch (Throwable $e) {
                $this->error("Gagal: {$e->getMessage()}");
                $failed++;
            }
        }

        $this->newLine();
        $this->info('=== HASIL MIGRASI ===');
        $this->info("Berhasil : {$success}");
        $this->info("Dilewati : {$skipped}");
        $this->error("Gagal    : {$failed}");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
