@extends('layouts.admin')
@section('title', 'Payment reconciliation')

@php
    $money = fn ($amount) => 'US$' . number_format((float) $amount, 2);
    $query = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp

@section('content')
<div class="head">
    <div>
        <h1>Payment reconciliation</h1>
        <p class="sub">{{ $from->format('j F Y') }} to {{ $to->format('j F Y') }}</p>
    </div>
    <div class="head__actions">
        <a class="btn btn--plain" href="{{ route('admin.orders.index') }}">Back to payments</a>
        <a class="btn" href="{{ route('admin.orders.export', $query) }}">Download as a spreadsheet (CSV)</a>
    </div>
</div>
<div class="panel">
    <form method="get" action="{{ route('admin.orders.reconciliation') }}" class="filters">
        <div class="field">
            <label for="from">From</label>
            <input id="from" name="from" type="date" value="{{ $from->toDateString() }}">
        </div>
        <div class="field">
            <label for="to">To</label>
            <input id="to" name="to" type="date" value="{{ $to->toDateString() }}">
        </div>
        <button class="btn btn--plain" type="submit">Show</button>
    </form>
</div>
<div class="stats">
    <div class="stat"><strong>{{ $money($receivedTotal) }}</strong><span>Received ({{ $receivedCount }} {{ $receivedCount === 1 ? 'payment' : 'payments' }})</span></div>
    <div class="stat"><strong>{{ $money($refundedTotal) }}</strong><span>Refunded ({{ $refundedCount }})</span></div>
    <div class="stat"><strong>{{ $money($receivedTotal - $refundedTotal) }}</strong><span>Net</span></div>
    <div class="stat"><strong>{{ $money($pendingTotal) }}</strong><span>Still awaiting payment ({{ $pendingCount }}), {{ $failedCount }} failed</span></div>
</div>
<div class="grid grid--2">
    <section class="panel">
        <h2>Received, by type</h2>
        <div class="table-wrap">
            <table class="table--compact">
                <thead><tr><th>Type</th><th>Payments</th><th>Amount</th></tr></thead>
                <tbody>
                    @foreach ($byType as $row)
                        <tr><td>{{ $row['label'] }}</td><td>{{ $row['count'] }}</td><td>{{ $money($row['total']) }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
    <section class="panel">
        <h2>Received, by how it was paid</h2>
        <p class="muted">Check each total against the statement from that bank or payment provider. "manual" means a staff member marked the order as paid.</p>
        <div class="table-wrap">
            <table class="table--compact">
                <thead><tr><th>Paid through</th><th>Payments</th><th>Amount</th></tr></thead>
                <tbody>
                    @forelse ($byGateway as $gateway => $row)
                        <tr><td>{{ $gateway }}</td><td>{{ $row['count'] }}</td><td>{{ $money($row['total']) }}</td></tr>
                    @empty
                        <tr><td colspan="3">No payments were received in this period.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
<div class="panel">
    <h2>Transactions</h2>
    <p class="muted">Every order placed, paid or refunded in this period.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Reference</th><th>Customer</th><th>For</th><th>Amount</th><th>Status</th><th>Placed</th><th>Paid</th><th>Refunded</th><th>Paid through</th></tr></thead>
            <tbody>
                @forelse ($rows as $order)
                    <tr>
                        <td><a href="{{ route('admin.orders.show', $order) }}">{{ $order->reference }}</a></td>
                        <td>{{ $order->customer_name }}</td>
                        <td>{{ $order->description }}</td>
                        <td>{{ $order->amountLabel() }}</td>
                        <td><span @class(['tag', 'tag--ok' => $order->isPaid(), 'tag--bad' => in_array($order->status, ['failed', 'cancelled']), 'tag--off' => $order->status === 'refunded'])>{{ $order->statusLabel() }}</span></td>
                        <td>{{ $order->created_at->format('j M Y') }}</td>
                        <td>{{ $order->paid_at?->format('j M Y') }}</td>
                        <td>{{ $order->refunded_at?->format('j M Y') }}</td>
                        <td>{{ $order->gateway }}{{ $order->gateway_reference ? ' (' . $order->gateway_reference . ')' : '' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="9">Nothing was placed, paid or refunded in this period.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
