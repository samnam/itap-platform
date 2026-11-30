<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Opening Google Maps</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 24px 16px;
            background: #111;
            color: #f5f5f5;
            text-align: center;
        }
        p { max-width: 28rem; line-height: 1.5; margin: 0 0 1rem; }
        .actions { display: flex; flex-direction: column; gap: 12px; margin-top: 1.5rem; width: 100%; max-width: 20rem; }
        .actions a {
            display: block;
            padding: 14px 18px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
        }
        .primary { background: #4285f4; color: #fff; }
        .secondary { background: #333; color: #e0e0e0; border: 1px solid #444; }
    </style>
</head>
<body>
    <p>If Google Maps did not open automatically, use the button below.</p>
    <div class="actions">
        <a class="primary" id="deeplink-anchor" href="{{ $deeplink }}">Open in Google Maps</a>
        @if(!empty($claimed_url))
            <a class="secondary" href="{{ $claimed_url }}">Continue in browser</a>
        @endif
    </div>
    <script>
        (function () {
            var deeplink = @json($deeplink);
            var iframe = document.createElement('iframe');
            iframe.setAttribute('title', 'Google Maps handoff');
            iframe.style.cssText = 'position:absolute;width:0;height:0;border:0;visibility:hidden';
            iframe.src = deeplink;
            document.body.appendChild(iframe);
        })();
    </script>
</body>
</html>
