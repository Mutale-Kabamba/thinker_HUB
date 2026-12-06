<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Certificate Verification — {{ config('app.name', 'think.er HUB') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800|space-grotesk:500,700&display=swap" rel="stylesheet" />
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f1f5f9;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: #1e293b;
        }
        h1, h2, h3, h4, h5, h6 {
            font-family: 'Space Grotesk', 'Segoe UI', sans-serif;
        }
        .card {
            background: #fff;
            border-radius: 16px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 36px rgba(15, 23, 42, 0.08);
            max-width: 540px;
            width: 100%;
            padding: 2rem;
            text-align: center;
        }
        .badge { display: flex; justify-content: center; }
        .pill {
            display: inline-block;
            margin-top: 0.75rem;
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            background: #dcfce7;
            color: #166534;
        }
        h1 { font-size: 1.35rem; margin-top: 0.65rem; font-weight: 800; }
        .valid h1 { color: #15803d; }
        .invalid h1 { color: #b91c1c; }
        dl {
            margin-top: 1.35rem;
            text-align: left;
            border-top: 1px solid #e2e8f0;
            padding-top: 0.75rem;
        }
        .row {
            padding: 0.6rem 0;
            border-bottom: 1px solid #f1f5f9;
        }
        dt {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #64748b;
            font-weight: 700;
        }
        dd {
            font-size: 0.96rem;
            font-weight: 600;
            margin-top: 0.18rem;
            color: #0f172a;
        }
        .sub {
            font-size: 0.82rem;
            font-weight: 400;
            color: #475569;
            margin-top: 0.2rem;
            line-height: 1.45;
        }
        .note { margin-top: 1.25rem; font-size: 0.8rem; color: #64748b; line-height: 1.5; }
        code { background: #f1f5f9; padding: 0.15rem 0.45rem; border-radius: 5px; font-size: 0.84rem; font-family: ui-monospace, monospace; }
    </style>
</head>
<body class="public-layout">
    @if ($certificate && $cert)
        <div class="card valid">
            <div class="badge">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#15803d" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
            <span class="pill">Verified Credential</span>
            <h1>Authentic Certificate</h1>
            <dl>
                <div class="row">
                    <dt>Platform</dt>
                    <dd>{{ $cert['platform'] }}</dd>
                </div>
                <div class="row">
                    <dt>Course</dt>
                    <dd>
                        {{ $cert['course_title'] }}
                        @if ($cert['course_code'] !== '')
                            <span style="color: #64748b; font-weight: 500;">({{ $cert['course_code'] }})</span>
                        @endif
                    </dd>
                    @if (! empty($cert['key_modules']))
                        <p class="sub"><strong>Key Modules:</strong> {{ implode(', ', $cert['key_modules']) }}</p>
                    @endif
                    <p class="sub"><strong>Skills Earned:</strong> {{ $cert['skills_earned'] }}</p>
                </div>
                <div class="row">
                    <dt>Student</dt>
                    <dd>{{ $cert['student_name'] }}</dd>
                </div>
                <div class="row">
                    <dt>Instructor</dt>
                    <dd>{{ $cert['instructor_name'] }}</dd>
                </div>
                <div class="row">
                    <dt>Date of Issue</dt>
                    <dd>{{ $cert['issued_date'] }}</dd>
                </div>
                <div class="row">
                    <dt>Verification Code</dt>
                    <dd><code>{{ $cert['verification_code'] }}</code></dd>
                </div>
            </dl>
            <p class="note">This certificate was officially issued by <strong>{{ $cert['platform'] }}</strong> and verified as authentic.</p>
        </div>
    @else
        <div class="card invalid">
            <div class="badge">
                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#b91c1c" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
            </div>
            <h1>Certificate Not Found</h1>
            <p class="note">
                No certificate matches verification code <code>{{ $code }}</code>.
                The code may be mistyped, or the certificate may have been revoked.
            </p>
        </div>
    @endif
</body>
</html>
