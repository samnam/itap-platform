<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Lead Summary</title>
</head>
<body style="margin:0;padding:20px;font-family:sans-serif;">
<div style="max-width:570px;margin:0 auto;">
<h1 style="font-size:24px;margin-bottom:16px;">Lead Summary – {{ $periodLabel }}</h1>
<p>Here are the new leads captured on your company cards.</p>

<table style="width:100%;border-collapse:collapse;margin:20px 0;font-size:14px;">
<thead>
<tr style="background:#f5f5f5;">
<th style="padding:10px;text-align:left;border:1px solid #ddd;">Name</th>
<th style="padding:10px;text-align:left;border:1px solid #ddd;">Phone</th>
<th style="padding:10px;text-align:left;border:1px solid #ddd;">Email</th>
<th style="padding:10px;text-align:left;border:1px solid #ddd;">Employee</th>
<th style="padding:10px;text-align:left;border:1px solid #ddd;">Date</th>
</tr>
</thead>
<tbody>
@foreach($leads as $lead)
<tr>
<td style="padding:10px;border:1px solid #ddd;">{{ $lead->name }}</td>
<td style="padding:10px;border:1px solid #ddd;">{{ $lead->phone }}</td>
<td style="padding:10px;border:1px solid #ddd;">{{ $lead->email ?? '–' }}</td>
<td style="padding:10px;border:1px solid #ddd;">{{ $lead->card?->full_name ?? '–' }}</td>
<td style="padding:10px;border:1px solid #ddd;">{{ $lead->created_at?->format('M j, Y H:i') ?? '–' }}</td>
</tr>
@if($lead->notes || $lead->company)
<tr>
<td colspan="5" style="padding:8px 10px;border:1px solid #ddd;font-size:12px;color:#666;">
@if($lead->company) Company: {{ $lead->company }}. @endif
@if($lead->notes) Notes: {{ $lead->notes }} @endif
</td>
</tr>
@endif
@endforeach
</tbody>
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
