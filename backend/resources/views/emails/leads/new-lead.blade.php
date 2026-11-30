<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>New Lead</title>
</head>
<body style="margin:0;padding:20px;font-family:sans-serif;">
<div style="max-width:570px;margin:0 auto;">
<h1 style="font-size:24px;margin-bottom:16px;">New Lead Received</h1>
<p>A new lead has been captured on your company card.</p>

<table style="width:100%;border-collapse:collapse;margin:20px 0;">
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Name</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->name }}</td></tr>
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Phone</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->phone }}</td></tr>
@if($lead->email)
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Email</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->email }}</td></tr>
@endif
@if($lead->company)
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Company</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->company }}</td></tr>
@endif
@if($lead->notes)
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Notes</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->notes }}</td></tr>
@endif
@if($lead->connected_with)
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Connected via</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->connected_with }}</td></tr>
@endif
@if($lead->card && $lead->card->full_name)
<tr><td style="padding:8px 0;border-bottom:1px solid #eee;"><strong>Employee / Card</strong></td><td style="padding:8px 0;border-bottom:1px solid #eee;">{{ $lead->card->full_name }}</td></tr>
@endif
</table>

<p style="color:#666;font-size:12px;margin-top:24px;">
@php
    $settings = $company->settings;
    $token = $settings?->lead_notification_unsubscribe_token ?? null;
    $unsubUrl = $token && $recipientEmail ? url('/newsletter/unsubscribe/' . $token . '?email=' . urlencode($recipientEmail)) : ($token ? url('/newsletter/unsubscribe/' . $token) : null);
@endphp
@if($unsubUrl)
<a href="{{ $unsubUrl }}" style="color:#666;">Unsubscribe from lead notifications</a>
@endif
&nbsp;| &copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.
</p>
</div>
</body>
</html>
