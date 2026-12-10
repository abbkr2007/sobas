<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Student ID Card | {{ $studentNumber }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            padding: 24px 12px;
            background: #f4f7f5;
            color: #18271e;
            font-family: Arial, sans-serif;
        }

        main {
            display: grid;
            justify-items: center;
            gap: 16px;
        }

        .toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            width: min(100%, 85.6mm);
        }

        .toolbar a, .toolbar button {
            border: 1px solid #19603c;
            border-radius: 5px;
            padding: 8px 10px;
            font: 600 13px Arial, sans-serif;
        }

        .toolbar a { color: #19603c; text-decoration: none; }
        .toolbar button { background: #19603c; color: #fff; cursor: pointer; }

        .student-card {
            display: grid;
            grid-template-rows: auto 1fr auto;
            width: 85.6mm;
            max-width: 100%;
            min-height: 53.98mm;
            overflow: hidden;
            border: 0.35mm solid #19603c;
            border-radius: 2.5mm;
            background: #fff;
            box-shadow: 0 6px 18px #18271e1a;
        }

        .card-heading {
            display: flex;
            align-items: center;
            gap: 2.4mm;
            border-bottom: 0.25mm solid #b4c9ba;
            padding: 2mm 3mm;
        }

        .card-heading img {
            flex: none;
            width: 9mm;
            height: 9mm;
            object-fit: contain;
        }

        .card-heading h1 {
            margin: 0 0 0.6mm;
            color: #134d2e;
            font-size: 3.45mm;
            line-height: 1.14;
        }

        .university { margin: 0; font-size: 2.8mm; }

        .card-body {
            display: grid;
            grid-template-columns: 20mm minmax(0, 1fr);
            align-items: center;
            gap: 3mm;
            padding: 2.5mm 3mm;
        }

        .portrait {
            display: grid;
            place-items: center;
            width: 20mm;
            height: 25mm;
            border: 0.25mm solid #c2d2c6;
            border-radius: 1.2mm;
            background: #eff5f0;
            object-fit: cover;
            object-position: center 35%;
            color: #4f6455;
            font-size: 2.65mm;
            text-align: center;
        }

        .student-name {
            margin: 0 0 1.6mm;
            font-size: 3.8mm;
            line-height: 1.15;
            overflow-wrap: anywhere;
        }

        .student-details {
            display: grid;
            grid-template-columns: max-content minmax(0, 1fr);
            gap: 0.8mm 2mm;
            margin: 0;
            font-size: 2.85mm;
            line-height: 1.18;
        }

        .student-details dt { font-weight: 600; }
        .student-details dd { margin: 0; overflow-wrap: anywhere; }

        .card-footer {
            padding: 1.4mm 3mm;
            background: #19603c;
            color: #fff;
            font-size: 2.75mm;
            font-weight: 700;
            letter-spacing: 0.38mm;
            text-align: center;
        }

        @page { margin: 10mm; }

        @media print {
            body { padding: 0; background: #fff; }
            main { display: block; }
            .toolbar { display: none; }
            .student-card {
                max-width: none;
                height: 53.98mm;
                box-shadow: none;
                break-inside: avoid;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</head>
<body>
    <main>
        <nav class="toolbar" aria-label="ID card actions">
            <a href="{{ route('student-id-cards.index') }}">Back to Student ID Cards</a>
            <button type="button" onclick="window.print()">Print ID Card</button>
        </nav>

        <article class="student-card" aria-label="Student ID Card">
            <header class="card-heading">
                <img src="{{ asset('images/logo.png') }}" alt="">
                <div>
                    <h1>School of Basic and Advanced Studies</h1>
                    <p class="university">Usmanu Danfodiyo University, Sokoto</p>
                </div>
            </header>

            <div class="card-body">
                @if($photoUrl)
                    <img class="portrait" src="{{ $photoUrl }}" alt="Student photo">
                @else
                    <div class="portrait">Photo unavailable</div>
                @endif

                <div>
                    <h2 class="student-name">{{ implode(' ', array_filter([$student->firstname, $student->middlename, $student->surname])) }}</h2>
                    <dl class="student-details">
                        <dt>Student Number</dt>
                        <dd>{{ $studentNumber }}</dd>
                        <dt>Programme</dt>
                        <dd>{{ ucwords(str_replace('_', ' ', $student->application_type ?? '')) }}</dd>
                        <dt>Session</dt>
                        <dd>{{ $viewingSession->label }}</dd>
                    </dl>
                </div>
            </div>

            <footer class="card-footer">STUDENT ID CARD</footer>
        </article>
    </main>
</body>
</html>
