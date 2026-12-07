<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Wedding RSVP cards · Jericho &amp; Camille</title>
    <style>
        * { box-sizing: border-box }
        body { margin: 0 auto; max-width: 190mm; padding: 1rem; font-family: Georgia, serif; color: #294536 }
        nav { display: flex; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem; font: 1rem system-ui }
        button { padding: .6rem 1rem; cursor: pointer }
        a { color: inherit }
        .cards { display: grid; grid-template-columns: repeat(auto-fit,minmax(min(100%,65mm),1fr)); gap: 4mm }
        article { border: 1px dashed #9ba798; text-align: center; padding: 5mm; break-inside: avoid }
        h2 { margin: 0; font-size: 16pt; overflow-wrap: anywhere }
        article p { margin: 1.5mm 0 }
        img { display: block; width: 38mm; height: 38mm; margin: auto }
        @page { margin: 10mm }
        @media print {
            nav { display: none }
            body { max-width: none; padding: 0 }
            .cards { grid-template-columns: repeat(2,minmax(0,1fr)) }
        }
    </style>
</head>
<body>
    <nav>
        <a href="{{ route('dashboard', request()->only('status')) }}">Guest list</a>
        @if ($guests->isNotEmpty())
            <button id="print" disabled>Print {{ $guests->count() }} {{ Str::plural('card', $guests->count()) }}</button>
            <span id="progress" role="status">Loading QR codes…</span>
        @endif
    </nav>
    <main class="cards">
        @forelse ($guests as $guest)
            <article>
                <p>Jericho &amp; Camille’s wedding</p>
                <h2>{{ $guest->invited_name }}</h2>
                <img src="{{ route('qr', $guest) }}" alt="Personal QR code for {{ $guest->invited_name }}">
                <p>Scan to RSVP · Type <strong>CONFIRMED</strong></p>
            </article>
        @empty
            <p>No invitations to print in this list.</p>
        @endforelse
    </main>
    <script>
        window.addEventListener('load', () => {
            const button = document.getElementById('print');
            if (!button) return;
            const ready = Array.from(document.images).every(image => image.naturalWidth > 0);
            document.getElementById('progress').textContent = ready ? '' : 'Some QR codes could not load. Refresh before printing.';
            button.disabled = !ready;
            button.addEventListener('click', () => window.print());
        });
    </script>
</body>
</html>
