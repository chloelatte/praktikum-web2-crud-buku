<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Models\Galeri;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class GaleriController extends Controller
{
    // Menampilkan detail buku beserta galeri fotonya
    public function show($buku_seo)
    {
        $buku = Buku::where('buku_seo', $buku_seo)->firstOrFail();

        $galeris = $buku->galeris;

        return view('galeri.show', compact('buku', 'galeris'));
    }

    // Menyimpan foto galeri baru
    public function store(
        Request $request,
        $buku_seo,
        CloudinaryService $cloudinary
    ) {
        $buku = Buku::where('buku_seo', $buku_seo)->firstOrFail();

        $validated = $request->validate([
            'nama_galeri' => ['required', 'string', 'min:3', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        $uploaded = $cloudinary->upload(
            $request->file('foto')->getRealPath(),
            'galeri'
        );

        $buku->galeris()->create([
            'nama_galeri' => $validated['nama_galeri'],
            'keterangan' => $validated['keterangan'] ?? null,
            'foto' => $uploaded['url'],
            'foto_public_id' => $uploaded['public_id'],
        ]);

        return redirect()->route('galeri.buku', $buku->buku_seo)
            ->with('pesan', 'Foto Galeri Berhasil Ditambahkan');
    }

    // Menampilkan form edit foto galeri
    public function edit(Galeri $galeri)
    {
        return view('galeri.edit', compact('galeri'));
    }

    // Memperbarui informasi dan foto galeri
    public function update(
        Request $request,
        Galeri $galeri,
        CloudinaryService $cloudinary
    ) {
        $validated = $request->validate([
            'nama_galeri' => ['required', 'string', 'min:3', 'max:100'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        // Jika pengguna mengunggah foto baru
        if ($request->hasFile('foto')) {
            $uploaded = $cloudinary->upload(
                $request->file('foto')->getRealPath(),
                'galeri'
            );

            // Hapus foto lama dari penyimpanan yang sesuai
            if ($galeri->foto_public_id) {
                $cloudinary->delete($galeri->foto_public_id);
            } elseif (
                $galeri->foto &&
                !Str::startsWith($galeri->foto, ['http://', 'https://'])
            ) {
                Storage::disk('public')->delete($galeri->foto);
            }

            $galeri->foto = $uploaded['url'];
            $galeri->foto_public_id = $uploaded['public_id'];
        }

        $galeri->nama_galeri = $validated['nama_galeri'];
        $galeri->keterangan = $validated['keterangan'] ?? null;

        $galeri->save();

        return redirect()->route('galeri.buku', $galeri->buku->buku_seo)
            ->with('pesan', 'Foto Galeri Berhasil Diperbarui');
    }

    // Menghapus foto galeri
    public function destroy(
        Galeri $galeri,
        CloudinaryService $cloudinary
    ) {
        $bukuSeo = $galeri->buku->buku_seo;

        if ($galeri->foto_public_id) {
            $cloudinary->delete($galeri->foto_public_id);
        } elseif (
            $galeri->foto &&
            !Str::startsWith($galeri->foto, ['http://', 'https://'])
        ) {
            Storage::disk('public')->delete($galeri->foto);
        }

        $galeri->delete();

        return redirect()->route('galeri.buku', $bukuSeo)
            ->with('pesan', 'Foto Galeri Berhasil Dihapus');
    }
}
