@extends('emails.layout')
@if ($kind === 'placed')
    @section('staff', '1')
@endif

@section('content')
    @if ($kind === 'placed')
        @include('emails._heading', ['text' => 'New ' . strtolower($order->typeLabel())])
        <p>{{ $order->customer_name }} has started a {{ strtolower($order->typeLabel()) }} on the website. Payment status: {{ $order->statusLabel() }}.</p>
    @elseif ($kind === 'receipt')
        @include('emails._heading', ['text' => 'Payment received'])
        <p>Dear {{ $order->customer_name }}, thank you. We have received your payment.</p>
    @else
        @include('emails._heading', ['text' => 'Your invoice from ' . config('afroiso.name')])
        <p>Dear {{ $order->customer_name }}, you can view and pay this invoice online using the secure link below.</p>
    @endif

    @include('emails._facts', ['facts' => [
        'Reference' => $order->reference,
        'For' => $order->description,
        'Amount' => $order->amountLabel(),
        'Name' => $kind === 'placed' ? $order->customer_name : null,
        'Email' => $kind === 'placed' ? $order->customer_email : null,
        'Phone' => $kind === 'placed' ? $order->customer_phone : null,
        'Organisation' => $kind === 'placed' ? $order->organisation : null,
        'Paid on' => $kind === 'receipt' && $order->paid_at ? $order->paid_at->format('j F Y, H:i') : null,
    ]])

    @if ($kind !== 'placed')
        @include('emails._button', ['url' => $order->payUrl(), 'label' => $kind === 'receipt' ? 'View your receipt' : 'View and pay this invoice'])
    @endif
@endsection
