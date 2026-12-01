@extends('layouts.admin')
@section('title', $order->reference)

@section('content')
<div class="head">
    <h1>{{ $order->typeLabel() }} {{ $order->reference }}</h1>
    <a class="btn btn--plain" href="{{ route('admin.orders.index') }}">Back to payments</a>
</div>
<div class="panel">
    <dl class="detail">
        <div><dt>Status</dt><dd><span @class(['tag', 'tag--ok' => $order->isPaid(), 'tag--bad' => in_array($order->status, ['failed', 'cancelled']), 'tag--off' => $order->status === 'refunded'])>{{ $order->statusLabel() }}</span></dd></div>
        <div><dt>For</dt><dd>{{ $order->description }}</dd></div>
        <div><dt>Amount</dt><dd>{{ $order->amountLabel() }}</dd></div>
        <div><dt>Customer</dt><dd>
            @if ($order->contact_id)
                <a href="{{ route('admin.contacts.show', $order->contact_id) }}">{{ $order->customer_name }}</a>
            @else
                {{ $order->customer_name }}
            @endif
            {{ $order->organisation ? '(' . $order->organisation . ')' : '' }}
        </dd></div>
        @if ($order->intake)
            <div><dt>Intake</dt><dd>{{ $order->intake->label() }}</dd></div>
        @endif
        @if ($order->project)
            <div><dt>Project</dt><dd>{{ $order->project->title }}</dd></div>
        @endif
        <div><dt>Email</dt><dd><a href="mailto:{{ $order->customer_email }}">{{ $order->customer_email }}</a></dd></div>
        @if ($order->customer_phone)
            <div><dt>Phone</dt><dd>{{ $order->customer_phone }}</dd></div>
        @endif
        <div><dt>Created</dt><dd>{{ $order->created_at->format('j F Y, H:i') }}</dd></div>
        @if ($order->paid_at)
            <div><dt>Paid</dt><dd>{{ $order->paid_at->format('j F Y, H:i') }} ({{ $order->gateway }}{{ $order->gateway_reference ? ', ' . $order->gateway_reference : '' }})</dd></div>
        @endif
        @if ($order->type === 'publication' && $order->isPaid())
            <div><dt>Sent to customer</dt><dd>{{ $order->fulfilled_at ? $order->fulfilled_at->format('j F Y, H:i') : 'Not sent yet' }}</dd></div>
        @endif
        @if ($order->refunded_at)
            <div><dt>Refunded</dt><dd>{{ $order->refunded_at->format('j F Y, H:i') }}</dd></div>
        @endif
        @if ($order->notes)
            <div><dt>Internal notes</dt><dd>{!! nl2br(e($order->notes)) !!}</dd></div>
        @endif
    </dl>
</div>
<div class="panel">
    <h2>Pay link</h2>
    <p>Anyone with this link can view this {{ $order->type === 'invoice' ? 'invoice' : 'order' }} and pay it. Send it only to the customer.</p>
    <div class="field">
        <label for="paylink">Link</label>
        <input id="paylink" type="text" value="{{ $order->payUrl() }}" readonly onclick="this.select()">
    </div>
    @if ($order->canBePaid())
        <div class="form__actions" style="margin-top: 16px">
            <form method="post" action="{{ route('admin.orders.send', $order) }}">
                @csrf
                <button class="btn" type="submit">Email pay link to {{ $order->customer_email }}</button>
            </form>
            <form method="post" action="{{ route('admin.orders.update', $order) }}" onsubmit="return confirm('Mark this as paid? Use this when the money was received outside the website.')">
                @csrf @method('put')
                <button class="btn btn--plain" type="submit" name="action" value="mark-paid">Mark as paid</button>
            </form>
            <form method="post" action="{{ route('admin.orders.update', $order) }}" onsubmit="return confirm('Cancel this order?')">
                @csrf @method('put')
                <button class="btn btn--plain" type="submit" name="action" value="cancel">Cancel</button>
            </form>
        </div>
    @endif
    @if ($order->type === 'publication' && $order->isPaid())
        <div class="form__actions" style="margin-top: 16px">
            <form method="post" action="{{ route('admin.orders.update', $order) }}">
                @csrf @method('put')
                @if ($order->needsSending())
                    <button class="btn" type="submit" name="action" value="mark-sent">Mark as sent to the customer</button>
                @else
                    <button class="btn btn--plain" type="submit" name="action" value="mark-unsent">Mark as not sent yet</button>
                @endif
            </form>
        </div>
    @endif
    @if ($order->isPaid())
        <div class="form__actions" style="margin-top: 16px">
            <form method="post" action="{{ route('admin.orders.update', $order) }}" onsubmit="return confirm('Mark this payment as refunded? Do this after the money has been returned to the customer. It cannot be changed back here.')">
                @csrf @method('put')
                <button class="btn btn--plain" type="submit" name="action" value="refund">Mark as refunded</button>
            </form>
        </div>
        <p class="muted">Marking as refunded only records it here and takes the amount out of the revenue figures. Return the money through the bank or payment provider first.</p>
    @endif
</div>
@endsection
