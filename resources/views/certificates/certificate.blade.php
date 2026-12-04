@php
    $isPdfMode = $isPdf ?? false;
    $parisiennePath = ! empty($cert['parisienne_font_path'])
        ? 'file:///' . ltrim(str_replace('\\', '/', $cert['parisienne_font_path']), '/')
        : null;
    $parisienneSrc = $isPdfMode && $parisiennePath
        ? $parisiennePath
        : ($cert['parisienne_font_url'] ?? asset('images/cert/Parisienne-Regular.ttf'));

    $ryePath = ! empty($cert['rye_font_path'])
        ? 'file:///' . ltrim(str_replace('\\', '/', $cert['rye_font_path']), '/')
        : null;
    $ryeSrc = $isPdfMode && $ryePath
        ? $ryePath
        : ($cert['rye_font_url'] ?? asset('images/cert/Rye-Regular.ttf'));

    $nameLen = mb_strlen((string) ($cert['student_name'] ?? ''));
    $studentFontPt = match (true) {
        $nameLen >= 34 => 24,
        $nameLen >= 26 => 30,
        $nameLen >= 20 => 35,
        default => 40,
    };

    $instructorLen = mb_strlen((string) ($cert['instructor_name'] ?? ''));
    $instructorFontPt = $instructorLen >= 26 ? 9.5 : 11;
    $instructorSigPt = match (true) {
        $instructorLen >= 28 => 14,
        $instructorLen >= 22 => 16.5,
        $instructorLen >= 16 => 19.5,
        default => 23,
    };

    $adminLen = mb_strlen((string) ($cert['admin_name'] ?? ''));
    $adminFontPt = $adminLen >= 26 ? 9.5 : 11;
    $adminSigPt = match (true) {
        $adminLen >= 28 => 14,
        $adminLen >= 22 => 16.5,
        $adminLen >= 16 => 19.5,
        default => 23,
    };
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Certificate — {{ $cert['course_title'] }}</title>
    <style>
        @font-face {
            font-family: 'Parisienne';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $parisienneSrc }}') format('truetype');
        }

        @font-face {
            font-family: 'Rye';
            font-style: normal;
            font-weight: 400;
            src: url('{{ $ryeSrc }}') format('truetype');
        }

        @page {
            size: A4 landscape;
            margin: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', ui-sans-serif, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            color: #5f706c;
            background: {{ $isPdfMode ? '#ffffff' : '#e2e8f0' }};
        }

        @if (! $isPdfMode)
        .screen-shell {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 1.5rem 1rem 2.5rem;
            gap: 1.25rem;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: center;
            gap: 0.65rem;
        }

        .toolbar a,
        .toolbar button {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            font-family: ui-sans-serif, system-ui, sans-serif;
            font-size: 0.85rem;
            font-weight: 700;
            padding: 0.55rem 1.2rem;
            border-radius: 9999px;
            border: 1px solid #6d28d9;
            background: #7c3aed;
            color: #ffffff;
            cursor: pointer;
            text-decoration: none;
            transition: background-color 0.15s ease;
        }

        .toolbar button.btn-print {
            background: #0f766e;
            border-color: #0f766e;
        }

        .toolbar a.btn-back {
            background: #ffffff;
            color: #475569;
            border-color: #cbd5e1;
        }

        .stage-wrap {
            width: 100%;
            max-width: 1122px;
            position: relative;
            margin: 0 auto;
        }

        .cert-sheet {
            box-shadow: 0 24px 60px rgba(15, 23, 42, 0.24);
            transform-origin: top left;
        }
        @endif

        .cert-sheet {
            position: relative;
            width: 297mm;
            height: 210mm;
            overflow: hidden;
            background: #ffffff;
            flex-shrink: 0;
        }

        .cert-bg {
            position: absolute;
            top: 0;
            left: 0;
            width: 297mm;
            height: 210mm;
            z-index: 0;
        }

        .cert-logo-slot {
            position: absolute;
            top: 22mm;
            left: 0;
            width: 297mm;
            text-align: center;
            z-index: 2;
        }

        .cert-logo-slot img {
            height: 17mm;
            width: auto;
        }

        .cert-heading-slot {
            position: absolute;
            top: 44mm;
            left: 0;
            width: 297mm;
            text-align: center;
            font-family: 'Rye', Georgia, serif;
            font-size: 40pt;
            line-height: 1.05;
            letter-spacing: 0.05em;
            color: #6d7f7b;
            z-index: 2;
        }

        .cert-subheading-slot {
            position: absolute;
            top: 63.5mm;
            left: 0;
            width: 297mm;
            text-align: center;
            font-family: 'Rye', Georgia, serif;
            font-size: 17.5pt;
            line-height: 1.1;
            letter-spacing: 0.06em;
            color: #6d7f7b;
            z-index: 2;
        }

        .cert-intro-slot {
            position: absolute;
            top: 79.5mm;
            left: 0;
            width: 297mm;
            text-align: center;
            font-size: 10.5pt;
            font-weight: 700;
            letter-spacing: 0.09em;
            text-transform: uppercase;
            color: #6b7c78;
            z-index: 2;
        }

        .cert-student-slot {
            position: absolute;
            top: {{ $studentFontPt <= 24 ? '100mm' : ($studentFontPt <= 30 ? '98mm' : '96mm') }};
            left: 28mm;
            width: 241mm;
            text-align: center;
            font-family: 'Parisienne', Georgia, serif;
            font-size: {{ $studentFontPt }}pt;
            line-height: 1.05;
            color: #5d6e6a;
            white-space: nowrap;
            overflow: hidden;
            z-index: 2;
        }

        .cert-body-slot {
            position: absolute;
            top: 120.5mm;
            left: 42mm;
            width: 213mm;
            text-align: center;
            font-size: 9.4pt;
            line-height: 1.46;
            color: #657571;
            z-index: 2;
        }

        .cert-body-slot strong {
            color: #465753;
            font-weight: 700;
        }

        .cert-issued-line {
            margin-top: 2mm;
            font-size: 9pt;
            color: #5f706c;
        }

        .sig-left-img-slot {
            position: absolute;
            top: 147mm;
            left: 22.5mm;
            width: 82mm;
            height: 19mm;
            text-align: center;
            overflow: hidden;
            z-index: 2;
        }

        .sig-right-img-slot {
            position: absolute;
            top: 147mm;
            left: 183.5mm;
            width: 82mm;
            height: 19mm;
            text-align: center;
            overflow: hidden;
            z-index: 2;
        }

        .sig-png {
            max-width: 58mm;
            max-height: 18mm;
            width: auto;
            height: auto;
            vertical-align: bottom;
        }

        .sig-fallback {
            display: inline-block;
            padding-top: 3.5mm;
            font-family: 'Parisienne', Georgia, serif;
            line-height: 1.05;
            color: #5c6d69;
            white-space: nowrap;
        }

        .signer-left-label {
            position: absolute;
            top: 170.5mm;
            left: 21mm;
            width: 85mm;
            text-align: center;
            z-index: 2;
        }

        .signer-right-label {
            position: absolute;
            top: 170.5mm;
            left: 182mm;
            width: 85mm;
            text-align: center;
            z-index: 2;
        }

        .signer-name-left {
            font-size: {{ $adminFontPt }}pt;
            font-weight: 700;
            color: #6a7a77;
            white-space: nowrap;
            overflow: hidden;
        }

        .signer-name-right {
            font-size: {{ $instructorFontPt }}pt;
            font-weight: 700;
            color: #6a7a77;
            white-space: nowrap;
            overflow: hidden;
        }

        .signer-role {
            margin-top: 0.7mm;
            font-size: 9.5pt;
            font-weight: 400;
            color: #7c8c89;
        }

        .qr-slot {
            position: absolute;
            top: 150.5mm;
            left: 108.5mm;
            width: 80mm;
            text-align: center;
            z-index: 2;
        }

        .qr-box {
            display: inline-block;
            background: #ffffff;
            padding: 1.2mm;
            border: 0.3mm solid #e2e8f0;
        }

        .qr-box img {
            display: block;
            width: 26mm;
            height: 26mm;
        }

        .cert-code-text {
            margin-top: 1.8mm;
            font-size: 8.2pt;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #5f706c;
        }

        .cert-code-sub {
            margin-top: 0.5mm;
            font-size: 6.8pt;
            letter-spacing: 0.04em;
            color: #83928f;
        }

        @if (! $isPdfMode)
        @media print {
            body {
                background: #ffffff;
            }
            .screen-shell {
                padding: 0;
                gap: 0;
                min-height: auto;
            }
            .toolbar {
                display: none !important;
            }
            .stage-wrap {
                max-width: none;
                height: auto !important;
                overflow: visible;
            }
            .cert-sheet {
                box-shadow: none;
                transform: none !important;
            }
        }
        @endif
    </style>
</head>
<body>
    @if (! $isPdfMode)
        <div class="screen-shell">
            <div class="toolbar">
                <a href="{{ route('certificates.download', ['certificate' => $certificate, 'format' => 'pdf']) }}">
                    Download PDF
                </a>
                <button type="button" class="btn-print" onclick="window.print()">
                    Print Certificate
                </button>
                <a href="{{ url('/learn/certificates') }}" class="btn-back">
                    Back to My Certificates
                </a>
            </div>
            <div class="stage-wrap">
    @endif

    <div class="cert-sheet">
        @if (! empty($cert['template_data_uri']))
            <img src="{{ $cert['template_data_uri'] }}" alt="" class="cert-bg">
        @endif

        <div class="cert-logo-slot">
            @if (! empty($cert['logo_data_uri']))
                <img src="{{ $cert['logo_data_uri'] }}" alt="{{ $cert['platform'] }}">
            @else
                <span style="font-size: 16pt; font-weight: 800; letter-spacing: 0.14em; color: #0b3b34;">{{ $cert['platform'] }}</span>
            @endif
        </div>

        <div class="cert-heading-slot">CERTIFICATE</div>
        <div class="cert-subheading-slot">OF COMPLETION</div>
        <div class="cert-intro-slot">THIS IS TO CERTIFY THAT</div>

        <div class="cert-student-slot">{{ $cert['student_name'] }}</div>

        <div class="cert-body-slot">
            <p>
                has successfully completed the
                <strong>{{ $cert['course_title'] }}</strong>{{ $cert['course_code'] !== '' ? ' (' . $cert['course_code'] . ')' : '' }}
                program{{ ! empty($cert['key_modules']) ? ', covering key modules including ' : '' }}@if (! empty($cert['key_modules']))<strong>{{ implode(', ', $cert['key_modules']) }}</strong>@endif,
                and demonstrating practical competencies in <strong>{{ $cert['skills_earned'] }}</strong>.
            </p>
            <p class="cert-issued-line">
                Issued on <strong>{{ $cert['issued_date'] }}</strong> under the accredited academic standards of
                <strong>Thinker HUB</strong>.
            </p>
        </div>

        <div class="sig-left-img-slot">
            @if (! empty($cert['admin_signature_uri']))
                <img src="{{ $cert['admin_signature_uri'] }}" alt="{{ $cert['admin_name'] }} Signature" class="sig-png">
            @else
                <span class="sig-fallback" style="font-size: {{ $adminSigPt }}pt;">{{ $cert['admin_name'] }}</span>
            @endif
        </div>

        <div class="signer-left-label">
            <div class="signer-name-left">{{ $cert['admin_name'] }}</div>
            <div class="signer-role">thinker HUB Admin</div>
        </div>

        <div class="sig-right-img-slot">
            @if (! empty($cert['instructor_signature_uri']))
                <img src="{{ $cert['instructor_signature_uri'] }}" alt="{{ $cert['instructor_name'] }} Signature" class="sig-png">
            @else
                <span class="sig-fallback" style="font-size: {{ $instructorSigPt }}pt;">{{ $cert['instructor_name'] }}</span>
            @endif
        </div>

        <div class="signer-right-label">
            <div class="signer-name-right">{{ $cert['instructor_name'] }}</div>
            <div class="signer-role">Course Instructor</div>
        </div>

        <div class="qr-slot">
            <div class="qr-box">
                <img src="{{ $cert['qr_data_uri'] }}" alt="Verify Certificate QR">
            </div>
            <div class="cert-code-text">{{ $cert['verification_code'] }}</div>
            <div class="cert-code-sub">Scan QR to verify credential</div>
        </div>
    </div>

    @if (! $isPdfMode)
            </div>
        </div>
        <script>
            (function () {
                const wrap = document.querySelector('.stage-wrap');
                const sheet = document.querySelector('.cert-sheet');
                if (!wrap || !sheet) return;
                const fitSheet = () => {
                    sheet.style.transform = 'none';
                    const sheetW = sheet.offsetWidth;
                    const sheetH = sheet.offsetHeight;
                    const availW = wrap.clientWidth;
                    if (!sheetW || !availW) return;
                    const scale = Math.min(1, availW / sheetW);
                    sheet.style.transform = 'scale(' + scale + ')';
                    wrap.style.height = Math.round(sheetH * scale) + 'px';
                };
                window.addEventListener('resize', fitSheet);
                window.addEventListener('DOMContentLoaded', fitSheet);
                fitSheet();
            })();
        </script>
    @endif
</body>
</html>
