<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title ?? 'Error' }} | iTap</title>

    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #000000;
            margin: 0;
            padding: 24px 16px;
            color: #ffffff;
        }
        .content {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 480px;
            width: 100%;
        }
        .logo {
            margin-bottom: 32px;
        }
        .logo img {
            height: 48px;
            width: auto;
            display: block;
        }
        .message {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1rem;
            line-height: 1.6;
            margin: 0 0 40px;
        }
        .message strong {
            color: #ffffff;
        }
        .app-buttons {
            display: flex;
            flex-wrap: wrap;
            gap: 16px;
            justify-content: center;
            margin-bottom: 40px;
        }
        .app-buttons a {
            display: inline-block;
            transition: opacity 0.2s;
        }
        .app-buttons a:hover {
            opacity: 0.9;
        }
        .app-buttons img {
            height: 44px;
            width: auto;
            display: block;
        }
        .slogan img {
            height: 24px;
            width: auto;
        }
        .footer {
            font-size: 0.75rem;
            color: rgba(255, 255, 255, 0.6);
        }
        @media (max-width: 400px) {
            .app-buttons {
                flex-direction: column;
                align-items: center;
            }
            .app-buttons img {
                height: 40px;
            }
        }
    </style>
</head>
<body>
    <div class="content">
        <div class="logo">
            <img src="{{ asset('images/wallet-pass/itap-logo.png') }}" alt="iTap.qa">
        </div>

        <p class="message">
            <strong>{{ $title ?? 'Something went wrong' }}</strong><br>
            {{ $message ?? 'An unexpected error occurred. Please try again later.' }}
        </p>

        <div class="app-buttons">
            <a href="https://apps.apple.com/eg/app/itap/id6757623325" target="_blank" rel="noopener">
                <img src="{{ asset('images/wallet-pass/apple_store_donwloud.png') }}" alt="Download on the App Store">
            </a>
            <a href="https://play.google.com/store/apps/details?id=com.itap.qa" target="_blank" rel="noopener">
                <img src="{{ asset('images/wallet-pass/google_play_store_downloud.png') }}" alt="GET IT ON Google Play">
            </a>
        </div>

        <div class="slogan">
            <img src="{{ asset('images/wallet-pass/digital-hands-logo.png') }}" alt="">
        </div>

        <div class="footer" style="font-family: 'Public Sans', sans-serif; font-weight: 400; font-style: normal; font-size: 12px; line-height: 20.63px; letter-spacing: 0; vertical-align: middle;">
            © {{ date('Y') }} - Rooted in Qatar, built for the <em style="font-style: italic;">future</em>
        </div>
    </div>
</body>
</html>
