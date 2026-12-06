<?php

namespace App\Http\Controllers;

use App\Models\Buku;
use App\Services\CloudinaryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class BukuController extends Controller
{
    public function index()
    {
        $batas = 5;
        $jumlah_buku = Buku::count();

        $data_buku = Buku::orderBy('id', 'desc')
            ->paginate($batas);

        $no = $batas * ($data_buku->currentPage() - 1);
        $total_harga = $data_buku->sum('harga');

        return view('buku.index', compact(
            'data_buku',
            'no',
            'jumlah_buku',
            'total_harga'
        ));
    }

    public function search(Request $request)
    {
        $batas = 5;
        $cari = $request->kata;

        $data_buku = Buku::where('judul', 'like', "%{$cari}%")
            ->orWhere('penulis', 'like', "%{$cari}%")
            ->orderBy('id', 'desc')
            ->paginate($batas)
            ->appends(['kata' => $cari]);

        $jumlah_buku = $data_buku->total();
        $no = $batas * ($data_buku->currentPage() - 1);

        return view('buku.search', compact(
            'jumlah_buku',
            'data_buku',
            'no',
            'cari'
        ));
    }

    public function create()
    {
        return view('buku.create');
    }

    public function store(Request $request, CloudinaryService $cloudinary)
    {
        $validated = $this->validasi($request);

        $validated['buku_seo'] = $this->buatSlugUnik($validated['judul']);

        if ($request->hasFile('cover')) {
            $uploaded = $cloudinary->upload(
                $request->file('cover')->getRealPath(),
                'covers'
            );

            $validated['cover'] = $uploaded['url'];
            $validated['cover_public_id'] = $uploaded['public_id'];
        }

        Buku::create($validated);

        return redirect()->route('buku.index')
            ->with('pesan', 'Data Buku Berhasil Ditambahkan');
    }

    public function edit(Buku $buku)
    {
        return view('buku.edit', compact('buku'));
    }

    public function update(
        Request $request,
        Buku $buku,
        CloudinaryService $cloudinary
    ) {
        $validated = $this->validasi($request, $buku);

        $validated['buku_seo'] = $this->buatSlugUnik(
            $validated['judul'],
            $buku
        );

        if ($request->hasFile('cover')) {
            $uploaded = $cloudinary->upload(
                $request->file('cover')->getRealPath(),
                'covers'
            );

            $validated['cover'] = $uploaded['url'];
            $validated['cover_public_id'] = $uploaded['public_id'];

            // Hapus cover lama dari penyimpanan yang sesuai.
            if ($buku->cover_public_id) {
                $cloudinary->delete($buku->cover_public_id);
            } elseif ($buku->cover && !Str::startsWith($buku->cover, ['http://', 'https://'])) {
                Storage::disk('public')->delete($buku->cover);
            }
        }

        $buku->update($validated);

        return redirect()->route('buku.index')
            ->with('pesan', 'Data Buku Berhasil di Update');
    }

    public function destroy(Buku $buku, CloudinaryService $cloudinary)
    {
        if ($buku->cover_public_id) {
            $cloudinary->delete($buku->cover_public_id);
        } elseif ($buku->cover && !Str::startsWith($buku->cover, ['http://', 'https://'])) {
            Storage::disk('public')->delete($buku->cover);
        }

        $buku->delete();

        return redirect()->route('buku.index')
            ->with('pesan', 'Data Buku Berhasil Dihapus');
    }

    private function validasi(Request $request, ?Buku $buku = null): array
    {
        $request->merge([
            'harga' => str_ireplace(
                ['Rp', '.', ' '],
                '',
                (string) $request->harga
            ),
        ]);

        return $request->validate([
            'judul' => [
                'bail',
                'required',
                'string',
                'min:3',
                'max:100',
            ],

            'penulis' => [
                'bail',
                'required',
                'string',
                'min:3',
                'max:30',
                "regex:/^[\\pL\\pN][\\pL\\pN\\s.,\\\\'-]*$/u",
            ],

            'harga' => [
                'bail',
                'required',
                'integer',
                'min:1000',
                'max:100000000',
            ],

            'tgl_terbit' => [
                'bail',
                'required',
                'date',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'cover' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048',
            ],
        ]);
    }

    private function buatSlugUnik(string $judul, ?Buku $buku = null): string
    {
        $slugDasar = Str::slug($judul);

        if ($slugDasar === '') {
            $slugDasar = 'buku';
        }

        $slug = $slugDasar;
        $nomor = 2;

        while (
            Buku::where('buku_seo', $slug)
                ->when($buku, function ($query) use ($buku) {
                    $query->where('id', '!=', $buku->id);
                })
                ->exists()
        ) {
            $slug = $slugDasar . '-' . $nomor;
            $nomor++;
        }

        return $slug;
    }
}
