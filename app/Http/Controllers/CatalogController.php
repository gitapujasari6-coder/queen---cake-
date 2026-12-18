<?php

namespace App\Http\Controllers;

use App\Models\Kategori;
use App\Models\Pesanan;
use App\Models\ProduksiHarian;
use App\Models\VarianKue;
use App\Services\PesananService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function index(): View
    {
        $kategoris = Kategori::with(['produkKue.varianKue' => function ($q) {
            $q->where('aktif', true)->orderBy('harga_jual');
        }])->orderBy('id_kategori')->get();

        $stokPerVarian = ProduksiHarian::query()
            ->where('status_batch', 'Tersedia')
            ->where('sisa_stok_ready', '>', 0)
            ->selectRaw('id_varian, SUM(sisa_stok_ready) as total_ready')
            ->groupBy('id_varian')
            ->pluck('total_ready', 'id_varian');

        $variansAktif = VarianKue::with('produkKue.kategori')
            ->where('aktif', true)
            ->orderBy('id_produk')
            ->orderBy('harga_jual')
            ->get();

        $galeriFoto = [
            ['file' => 'cake-pink-ceri.jpg', 'judul' => 'Kue Ulang Tahun Bento (Pink Ceri)'],
            ['file' => 'cake-putih-pita.jpg', 'judul' => 'Kue Ulang Tahun Putih Pita'],
            ['file' => 'cake-cokelat-stroberi.jpg', 'judul' => 'Cake Cokelat Stroberi'],
            ['file' => 'cake-kuning-bunga.jpg', 'judul' => 'Cake Kuning Bunga'],
            ['file' => 'cake-ultah-luar-angkasa.jpg', 'judul' => 'Cake Tema Luar Angkasa'],
            ['file' => 'cake-tingkat-ungu.jpg', 'judul' => 'Cake Tingkat Ungu'],
            ['file' => 'cake-tingkat-hewan.jpg', 'judul' => 'Cake Tingkat Karakter Hewan'],
            ['file' => 'donat-aneka.jpg', 'judul' => 'Donat Aneka Topping'],
            ['file' => 'donat-tower.jpg', 'judul' => 'Donat Tower Spesial'],
            ['file' => 'brownies-aneka-topping.jpg', 'judul' => 'Brownies Aneka Topping'],
            ['file' => 'kue-soes.jpg', 'judul' => 'Kue Soes Vla Lembut'],
            ['file' => 'risol-ayam.jpg', 'judul' => 'Risol Ayam Gurih'],
            ['file' => 'snack-box-pie-soes-pastel.jpg', 'judul' => 'Pie Buah & Pastel / Snack Box'],
        ];

        return view('pelanggan.katalog', compact('kategoris', 'stokPerVarian', 'variansAktif', 'galeriFoto'));
    }

    public function storeOrder(Request $request, PesananService $pesananService): RedirectResponse
    {
        $validated = $request->validate([
            'nama_pelanggan' => ['required', 'string', 'max:100'],
            'no_whatsapp' => ['required', 'string', 'max:20'],
            'jenis_pesanan' => ['required', 'in:Pre-Order,Ready Stock'],
            'tgl_ambil' => ['required_if:jenis_pesanan,Pre-Order', 'nullable', 'date'],
            'catatan_pesanan' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_varian' => ['required', 'exists:varian_kue,id_varian'],
            'items.*.jumlah' => ['required', 'integer', 'min:0'],
            'items.*.catatan_custom' => ['nullable', 'string', 'max:150'],
        ]);

        $pesanan = $pesananService->buatPesanan($validated, Auth::id());

        return redirect()
            ->route('pesanan.lacak', ['kode' => $pesanan->kode_pesanan])
            ->with('success', "Pesanan {$pesanan->kode_pesanan} berhasil dicatat! Pelunasan dilakukan saat pengambilan kue.");
    }

    public function trackOrder(Request $request): View
    {
        $kode = trim((string) $request->query('kode', ''));
        $pesanan = null;

        if ($kode !== '') {
            $pesanan = Pesanan::with(['pelanggan', 'detailPesanan.varianKue.produkKue', 'pembayaran'])
                ->where('kode_pesanan', $kode)
                ->first();
        }

        $riwayatSaya = collect();
        if (Auth::check() && Auth::user()->pelanggan) {
            $riwayatSaya = Pesanan::with(['detailPesanan.varianKue.produkKue', 'pembayaran'])
                ->where('id_pelanggan', Auth::user()->pelanggan->id_pelanggan)
                ->orderByDesc('tgl_pesan')
                ->get();
        }

        $waNumber = (string) config('services.queen_cake.whatsapp_number', '6281234567890');

        return view('pelanggan.lacak', compact('kode', 'pesanan', 'riwayatSaya', 'waNumber'));
    }
}
