@extends('layouts.portal')

@section('title', 'Invoice ' . $invoice->invoice_number)

@section('content')
    <div class="page-heading invoice-page-actions">
        <div><h1>Invoice</h1><p>Dokumen tagihan untuk shipment CargoTrace.</p></div>
        <div class="toolbar"><a class="btn subtle" href="{{ route('shipments.show', $invoice->shipment) }}">Kembali ke shipment</a><button class="btn primary invoice-print-button" type="button" onclick="window.print()">Cetak / Simpan PDF</button></div>
    </div>

    <article class="panel invoice-page">
        <header class="invoice-document-header">
            <div><span class="invoice-kicker">CARGOTRACE · BILLING</span><h1>INVOICE</h1><strong>{{ $issuerName }}</strong></div>
            <div class="invoice-document-number"><span>Nomor invoice</span><strong>{{ $invoice->invoice_number }}</strong><span>Diterbitkan {{ $invoice->created_at->format('d M Y') }}</span></div>
        </header>

        <section class="invoice-bill-to">
            <div><span>DITAGIHKAN KEPADA</span><strong>{{ $invoice->shipment->customer?->company_name ?: $invoice->shipment->customer?->name }}</strong><small>{{ $invoice->shipment->customer?->email }}</small></div>
            <div><span>DETAIL SHIPMENT</span><strong>{{ $invoice->shipment->shipment_number }}</strong><small>{{ $invoice->shipment->origin?->city }}, {{ $invoice->shipment->origin?->country }} → {{ $invoice->shipment->destination?->city }}, {{ $invoice->shipment->destination?->country }}</small></div>
        </section>

        <div class="table-wrap invoice-table-wrap">
            <table class="data-table invoice-table"><thead><tr><th>Deskripsi</th><th>Jumlah</th><th>Total</th></tr></thead><tbody>
                <tr><td>{{ $invoice->description }}</td><td>1</td><td>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</td></tr>
            </tbody></table>
        </div>

        <section class="invoice-total-row"><span>Total tagihan</span><strong>Rp {{ number_format((float) $invoice->amount, 0, ',', '.') }}</strong></section>
        <section class="invoice-payment-row"><div><span>Status</span><strong class="invoice-status {{ $invoice->status === 'paid' ? 'is-paid' : 'is-pending' }}">{{ $invoice->status === 'paid' ? 'Lunas · simulasi' : 'Belum dibayar' }}</strong></div>
            @if ($invoice->status === 'paid')<div><span>Metode</span><strong>{{ ['qris' => 'QRIS', 'bank_transfer' => 'Transfer bank', 'card' => 'Kartu'][$invoice->payment_method] ?? 'Pembayaran' }}</strong></div><div><span>Referensi transaksi</span><strong>{{ $invoice->transaction_reference }}</strong></div>@endif
        </section>
        <footer class="invoice-document-footer"><strong>PERHATIAN: INVOICE SIMULASI</strong><p>Dokumen ini dibuat untuk demonstrasi CargoTrace atas nama {{ $issuerName }}. Ini bukan permintaan pembayaran komersial. Tidak ada payment gateway atau uang sungguhan yang diproses.</p></footer>
    </article>
@endsection
