<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Item barcodes · {{ config('app.name') }}</title>
    {{-- Plain black on white, sized for a 3 × 8 sheet of A4 stickers. --}}
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #fff; color: #000; font-family: Arial, sans-serif; }
        .bar { padding: 16px; font-size: 16px; }
        .bar button { margin-right: 12px; padding: 12px 20px; border: 0; border-radius: 8px; background: #b5121b; color: #fff; font: bold 16px Arial, sans-serif; cursor: pointer; }
        .sheet { display: grid; grid-template-columns: repeat(3, 70mm); grid-auto-rows: 37.125mm; width: 210mm; }
        .label { display: grid; grid-template-columns: 22mm 1fr; align-items: center; gap: 3mm; padding: 4mm; overflow: hidden; break-inside: avoid; outline: 1px dashed #ccc; }
        .label .qr { width: 22mm; height: 22mm; }
        .label .barcode { display: block; width: 100%; height: 9mm; margin: 1.5mm 0 1mm; }
        .name { font-size: 9pt; font-weight: bold; line-height: 1.15; }
        .code { font: 8pt monospace; }
        @media print { .bar { display: none; } .label { outline: 0; } }
    </style>
</head>
<body>
    <div class="bar"><button type="button" onclick="print()">Print</button> Print at 100% size on A4, 24 stickers per sheet (70 × 37 mm).</div>
    <div class="sheet">
        @foreach ($labels as $label)
            @for ($i = 0; $i < $copies; $i++)
                <div class="label">
                    <img class="qr" src="{{ $label['qr'] }}" alt="">
                    <div>
                        <div class="name">{{ $label['name'] }}</div>
                        <img class="barcode" src="{{ $label['barcode'] }}" alt="Barcode {{ $label['code'] }}">
                        <div class="code">{{ $label['code'] }}</div>
                    </div>
                </div>
            @endfor
        @endforeach
    </div>
</body>
</html>
