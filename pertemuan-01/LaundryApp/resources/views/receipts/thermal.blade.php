<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Nota {{ $order->order_number }}</title>
    @php $mm = $width === '80' ? 72 : 48; @endphp
    <style>
        @page { size: {{ $width }}mm auto; margin: 2mm; }
        * { box-sizing: border-box; }
        body { font-family: "Courier New", monospace; font-size: 11px; line-height: 1.35; width: {{ $mm }}mm; margin: 0 auto; color: #000; }
        .c { text-align: center; } .r { text-align: right; } .b { font-weight: bold; }
        hr { border: 0; border-top: 1px dashed #000; margin: 4px 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; word-break: break-word; }
        .tools { margin: 8px 0; text-align: center; }
        @media print { .tools { display: none; } }
    </style>
</head>
<body>
<div class="tools">
    <button onclick="window.print()">Cetak</button>
    <a href="{{ route('orders.receipt', [$order, 'width' => $width === '80' ? 58 : 80]) }}">Ganti ke {{ $width === '80' ? '58' : '80' }}mm</a>
</div>

<div class="c b">{{ config('app.name') }}</div>
<div class="c b">{{ $order->branch->name }}</div>
<div class="c">{{ $order->branch->address }}</div>
<div class="c">Telp {{ $order->branch->phone }}</div>
@if($isCopy)<div class="c b">*** SALINAN (cetak ulang) ***</div>@endif
<hr>
<div>Nota : {{ $order->order_number }}</div>
<div>Tgl  : {{ $order->received_at->format('d/m/Y H:i') }}</div>
<div>Plgn : {{ $order->customer->name }}</div>
<div>HP   : {{ $order->customer->phone }}</div>
<hr>
@foreach($order->items as $item)
    <div class="b">{{ $item->service_name_snapshot }}</div>
    <table>
        <tr>
            <td>{{ rtrim(rtrim(number_format((float) $item->quantity, 3, ',', '.'), '0'), ',') }} {{ $item->unit_snapshot }} x {{ number_format($item->unit_price, 0, ',', '.') }}</td>
            <td class="r">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
        </tr>
    </table>
    @if($item->item_notes)<div>  ({{ $item->item_notes }})</div>@endif
@endforeach
<hr>
<table>
    <tr><td>Subtotal</td><td class="r">{{ number_format($order->subtotal, 0, ',', '.') }}</td></tr>
    @if($order->discount_amount > 0)<tr><td>Diskon</td><td class="r">-{{ number_format($order->discount_amount, 0, ',', '.') }}</td></tr>@endif
    @if($order->additional_fee > 0)<tr><td>Biaya tambahan</td><td class="r">{{ number_format($order->additional_fee, 0, ',', '.') }}</td></tr>@endif
    <tr class="b"><td>TOTAL</td><td class="r">{{ number_format($order->total_amount, 0, ',', '.') }}</td></tr>
    <tr><td>Dibayar</td><td class="r">{{ number_format($order->paid_amount, 0, ',', '.') }}</td></tr>
    <tr class="b"><td>Sisa</td><td class="r">{{ number_format($order->remaining, 0, ',', '.') }}</td></tr>
</table>
<div>Status bayar: {{ $order->payment_status->label() }}</div>
<hr>
<div>Estimasi selesai:</div>
<div class="b">{{ $order->estimated_completion_at?->format('d/m/Y H:i') }}</div>
<hr>
<div class="c">Terima kasih.</div>
<div class="c">Simpan nota ini untuk pengambilan cucian.</div>
<div class="c">Komplain maks. 1x24 jam setelah pengambilan.</div>
<br><br>
</body>
</html>
