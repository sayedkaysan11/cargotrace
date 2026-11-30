@extends('layouts.portal')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
    <div class="page-heading invoice-page-actions">
        <div><h1>Invoice</h1><p>Rincian tagihan untuk pengiriman CargoTrace.</p></div>
        <div class="toolbar">
            <a class="btn subtle" href="{{ route('shipments.show', $invoice->shipment) }}">Kembali ke shipment</a>
            <button class="btn primary invoice-print-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button>
        </div>
    </div>

    <article class="panel invoice-page">
        <header class="invoice-document-header">
            <div class="invoice-brand">
                <span class="invoice-brand-mark" aria-hidden="true">CT</span>
                <div><strong>CargoTrace</strong><span>Global Shipment Visibility</span></div>
            </div>
            <div class="invoice-title-block">
                <span class="invoice-kicker">DOKUMEN TAGIHAN</span>
                <h1>INVOICE</h1>
                <span class="invoice-status {{ $invoice->status === 'paid' ? 'is-paid' : 'is-pending' }}">
                    {{ $invoice->status === 'paid' ? 'Pembayaran tercatat' : 'Belum dibayar' }}
                </span>
            </div>
        </header>

        <section class="invoice-parties">
            <div class="invoice-party">
                <span class="invoice-section-label">DITERBITKAN OLEH</span>
                <strong>{{ $issuerName }}</strong>
                <small>CargoTrace</small>
            </div>
            <div class="invoice-party">
                <span class="invoice-section-label">DITAGIHKAN KEPADA</span>
                <strong>{{ $invoice->shipment->customer?->company_name ?: $invoice->shipment->customer?->name }}</strong>
                <small>{{ $invoice->shipment->customer?->email }}</small>
            </div>
        </section>

        <section class="invoice-meta-grid" aria-label="Informasi invoice">
            <div><span>Nomor invoice</span><strong>{{ $invoice->invoice_number }}</strong></div>
            <div><span>Tanggal terbit</span><strong>{{ $invoice->created_at->format('d M Y') }}</strong></div>
            <div><span>Nomor shipment</span><strong>{{ $invoice->shipment->shipment_number }}</strong></div>
            <div><span>Rute pengiriman</span><strong>{{ $invoice->shipment->origin?->city }}, {{ $invoice->shipment->origin?->country }} <span aria-hidden="true">→</span> {{ $invoice->shipment->destination?->city }}, {{ $invoice->shipment->destination?->country }}</strong></div>
        </section>

        <div class="table-wrap invoice-table-wrap">
            <table class="data-table invoice-table">
                <thead><tr><th>Deskripsi</th><th>Jumlah</th><th>Harga satuan</th><th>Total</th></tr></thead>
                <tbody>
                    <tr>
                        <td>{{ $invoice->description }}</td>
                        <td>1</td>
                        <td>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <section class="invoice-total-row">
            <div><span>Total tagihan</span><small>Mata uang: {{ $invoice->currency }}</small></div>
            <strong>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</strong>
        </section>

        @if ($invoice->status === 'paid')
            <section class="invoice-payment-row">
                <div><span>Metode pembayaran</span><strong>{{ ['qris' => 'QRIS', 'bank_transfer' => 'Transfer bank', 'card' => 'Kartu'][$invoice->payment_method] ?? 'Pembayaran' }}</strong></div>
                <div><span>Referensi</span><strong>{{ str_replace('DEMO-', 'CT-PAY-', $invoice->transaction_reference) }}</strong></div>
                <div><span>Waktu dicatat</span><strong>{{ $invoice->paid_at?->format('d M Y, H:i') }}</strong></div>
            </section>
        @endif

        <footer class="invoice-document-footer">
            <strong>INFORMASI PEMBAYARAN</strong>
            <p>Status pembayaran dicatat di CargoTrace. Penerimaan dana belum diverifikasi oleh penyedia pembayaran.</p>
            <span>Invoice {{ $invoice->invoice_number }} · {{ $issuerName }}</span>
        </footer>
    </article>
@endsection
