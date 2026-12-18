@extends('layouts.app')

@section('title', 'Lacak Pesanan — Queen Cake')

@section('content')
<div class="card mb-3">
    <h2>Lacak Status Pesanan &amp; Tagihan</h2>
    <form method="GET" action="{{ route('pesanan.lacak') }}" class="flex-between" style="max-width:520px;">
        <input type="text" name="kode" value="{{ $kode }}" placeholder="Masukkan Kode Pesanan (contoh: QC-20261215-001)" style="flex:1;">
        <button type="submit" class="btn btn-primary">Cari</button>
    </form>
</div>

@if($kode !== '' && ! $pesanan)
    <div class="alert alert-danger">Pesanan dengan kode <strong>{{ $kode }}</strong> tidak ditemukan.</div>
@endif

@if($pesanan)
    <div class="card mb-3">
        <div class="flex-between mb-3">
            <div>
                <h3 style="margin:0;">{{ $pesanan->kode_pesanan }}</h3>
                <span class="text-muted">Pemesan: {{ $pesanan->pelanggan->nama_pelanggan }} ({{ $pesanan->pelanggan->no_whatsapp }})</span>
            </div>
            <div>
                <span class="badge badge-blue">{{ $pesanan->jenis_pesanan }}</span>
                <span class="badge badge-pink">{{ $pesanan->status_pesanan }}</span>
            </div>
        </div>

        <p class="text-muted">
            Tanggal Pesan: <strong>{{ $pesanan->tgl_pesan->format('d/m/Y H:i') }}</strong> |
            Jadwal Ambil: <strong>{{ $pesanan->tgl_ambil->format('d/m/Y H:i') }}</strong>
        </p>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Produk &amp; Varian</th>
                        <th>Jumlah</th>
                        <th>Harga Satuan</th>
                        <th>Catatan Custom</th>
                        <th class="text-right">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($pesanan->detailPesanan as $d)
                        <tr>
                            <td>{{ $d->varianKue->produkKue->nama_kue }} — {{ $d->varianKue->nama_varian }}</td>
                            <td>{{ $d->jumlah }} {{ $d->varianKue->produkKue->satuan }}</td>
                            <td>Rp {{ number_format($d->harga_saat_pesan, 0, ',', '.') }}</td>
                            <td>{{ $d->catatan_custom ?: '-' }}</td>
                            <td class="text-right">Rp {{ number_format($d->subtotal, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="grid grid-3 mt-3">
            <div style="background:#f8fafc; padding:12px; border-radius:8px;">
                <div class="kpi-lbl">Total Tagihan</div>
                <div style="font-size:20px; font-weight:800;">Rp {{ number_format($pesanan->total_tagihan, 0, ',', '.') }}</div>
            </div>
            <div style="background:#f0fdfa; padding:12px; border-radius:8px;">
                <div class="kpi-lbl">Sudah Dibayar</div>
                <div style="font-size:20px; font-weight:800; color:var(--teal);">Rp {{ number_format($pesanan->total_terbayar, 0, ',', '.') }}</div>
            </div>
            <div style="background:#fffbeb; padding:12px; border-radius:8px;">
                <div class="kpi-lbl">Sisa Pelunasan Saat Ambil</div>
                <div style="font-size:20px; font-weight:800; color:var(--amber);">Rp {{ number_format($pesanan->sisa_tagihan, 0, ',', '.') }}</div>
            </div>
        </div>

        @php
            $waText = urlencode("Halo Queen Cake, saya ingin konfirmasi pesanan {$pesanan->kode_pesanan} atas nama {$pesanan->pelanggan->nama_pelanggan}. Total tagihan Rp " . number_format($pesanan->total_tagihan, 0, ',', '.'));
            $waNumberDigits = preg_replace('/\D+/', '', $waNumber ?? '');
        @endphp
        <div class="mt-3">
            @if(! empty($waNumberDigits))
                <a href="https://wa.me/{{ $waNumberDigits }}?text={{ $waText }}" target="_blank" class="btn btn-teal">
                    Konfirmasi via WhatsApp Queen Cake
                </a>
            @else
                <span class="text-muted">Nomor WhatsApp Queen Cake belum dikonfigurasi.</span>
            @endif
        </div>
    </div>
@endif

@if($riwayatSaya->isNotEmpty())
    <div class="card">
        <h3>Riwayat Pesanan Saya</h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Jenis</th>
                        <th>Tgl Ambil</th>
                        <th>Status</th>
                        <th>Total</th>
                        <th>Sisa Bayar</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($riwayatSaya as $r)
                        <tr>
                            <td><a href="{{ route('pesanan.lacak', ['kode' => $r->kode_pesanan]) }}"><strong>{{ $r->kode_pesanan }}</strong></a></td>
                            <td>{{ $r->jenis_pesanan }}</td>
                            <td>{{ $r->tgl_ambil->format('d/m/Y H:i') }}</td>
                            <td><span class="badge badge-pink">{{ $r->status_pesanan }}</span></td>
                            <td>Rp {{ number_format($r->total_tagihan, 0, ',', '.') }}</td>
                            <td>Rp {{ number_format($r->sisa_tagihan, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
@endsection
