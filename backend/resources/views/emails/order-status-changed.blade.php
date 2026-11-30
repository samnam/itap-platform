<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Order Status Update</title>
</head>
<body style="margin:0;padding:20px;font-family:sans-serif;">
<div style="max-width:570px;margin:0 auto;">
<h1 style="font-size:24px;margin-bottom:16px;">Order Status Update</h1>
<p>Your order <strong>#{{ $order->id }}</strong> status has been changed to <strong>{{ ucfirst(strtolower($newStatus)) }}</strong>.</p>
@if($order->varianse && $order->varianse->product)
<p><strong>Product:</strong> {{ $order->varianse->product->name ?? 'N/A' }}</p>
@endif
<p><strong>Quantity:</strong> {{ $order->qty }}</p>
<p>Thank you for your order!</p>
<p style="color:#666;font-size:12px;">&copy; {{ date('Y') }} {{ config('app.name') }}. All rights reserved.</p>
</div>
</body>
</html>
