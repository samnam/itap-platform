<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <meta property="og:site_name" content="iTap">
    <meta property="og:type" content="profile">
    <meta property="og:url" content="{{ url()->current() }}">
    
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    
    <meta property="og:image" content="{{ $image }}">
    <meta property="og:image:secure_url" content="{{ $image }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta property="og:image:alt" content="{{ $title }}">

    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $title }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $image }}">

    <title>{{ $title }}</title>

    <script>
        // We use the $redirectUrl passed from the controller.
        // This URL points to the Frontend Domain (admin.itap.qa).
        // The '??' operator provides a fallback to the standard profile slug if the variable is missing.
        
        var targetUrl = @json($redirectUrl ?? 'https://admin.itap.qa/' . $user->profile_url_slug, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        
        // Execute redirection immediately
        window.location.href = targetUrl;
    </script>
    
    <style>
        body { 
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif; 
            display: flex; 
            justify-content: center; 
            align-items: center; 
            height: 100vh; 
            background-color: #f3f4f6; 
            margin: 0;
            color: #374151;
        }
        .loader-container { 
            text-align: center; 
            background: white;
            padding: 40px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }
        .profile-img {
            width: 120px; 
            height: 120px; 
            border-radius: 50%; 
            object-fit: cover; 
            margin-bottom: 20px;
            border: 4px solid #e5e7eb;
        }
        h3 {
            margin: 0;
            font-size: 1.25rem;
            font-weight: 600;
        }
        p {
            margin-top: 10px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <div class="loader-container">
        <img src="{{ $image }}" alt="Profile Image" class="profile-img">
        
        <h3>{{ $title }}</h3>
        <p>Redirecting to profile...</p>
    </div>
</body>
</html>