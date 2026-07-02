<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>روشتة — {{ $rx->consultation->patient->full_name }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Cairo', 'Inter', sans-serif;
            background: #eef2f6;
            color: #1E293B;
            line-height: 1.5;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .no-print {
            display: flex;
            gap: 10px;
            padding: 14px 20px;
            background: #fff;
            border-bottom: 1px solid #E2E8F0;
            position: sticky;
            top: 0;
            z-index: 999;
            flex-wrap: wrap;
            align-items: center;
        }

        .no-print-label {
            font-size: 12px;
            color: #64748B;
            margin-inline-start: auto;
            font-style: italic;
        }

        .btn-print {
            background: #2A7F62;
            color: #fff;
            border: none;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-print-data {
            background: #fff;
            color: #2A7F62;
            border: 1.5px solid #2A7F62;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .btn-back {
            background: #fff;
            color: #475569;
            border: 1px solid #cbd5e1;
            padding: 9px 20px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            text-decoration: none;
            font-family: inherit;
        }

        .page-wrap {
            max-width: 794px;
            margin: 24px auto;
            padding: 0 16px 40px;
        }

        @include('components.prescription.print-styles')

        @page { size: A4 portrait; margin: 12mm; }

        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .page-wrap { margin: 0; padding: 0; max-width: 100%; }
            .rx-sheet { box-shadow: none; border-radius: 0; padding: 16px 20px; }
        }
    </style>
</head>
<body>

<div class="no-print">
    <button class="btn-print" type="button" onclick="printFull()">🖨️ طباعة كاملة (مع الهيدر)</button>
    <button class="btn-print-data" type="button" onclick="printDataOnly()">📄 طباعة بيانات فقط</button>
    @if(Route::has('clinic.consultations.show'))
        <a href="{{ route('clinic.consultations.show', $rx->consultation->id) }}" class="btn-back">← رجوع</a>
    @endif
    <span class="no-print-label">الطباعة الكاملة: تتضمن الهيدر والفوتر | بيانات فقط: للروشتات الجاهزة من المطبعة</span>
</div>

<div class="page-wrap">
    <div class="rx-sheet">
        @include('prescriptions._sheet', ['consultation' => $consultation, 'rx' => $rx, 'clinic' => $clinic ?? null])
    </div>
</div>

<script>
    function printFull() {
        document.body.classList.remove('rx-data-only');
        window.print();
    }

    function printDataOnly() {
        document.body.classList.add('rx-data-only');
        window.print();
        // Remove class after print dialog closes
        window.addEventListener('afterprint', function () {
            document.body.classList.remove('rx-data-only');
        }, { once: true });
    }
</script>

</body>
</html>
