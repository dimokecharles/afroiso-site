@extends('layouts.admin')
@section('title', 'Coupons')

@section('content')
<div class="head">
    <h1>Coupons</h1>
    <a class="btn" href="{{ route('admin.coupons.create') }}">New coupon</a>
</div>
<div class="panel">
    <p class="muted">Customers type a coupon code on the payment page for a course or a publication. Coupons do not apply to consulting invoices.</p>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Code</th><th>Discount</th><th>For</th><th>Used (paid)</th><th>Discount given</th><th>Limit</th><th>Expires</th><th>Status</th><th><span class="vh">Actions</span></th></tr></thead>
            <tbody>
                @forelse ($coupons as $coupon)
                    @php $expired = $coupon->expires_on && $coupon->expires_on->endOfDay()->isPast(); @endphp
                    <tr>
                        <td><strong>{{ $coupon->code }}</strong></td>
                        <td>{{ $coupon->label() }}</td>
                        <td>{{ $coupon->course?->title ?? 'All courses and publications' }}</td>
                        <td>{{ (int) ($used[$coupon->code]->total ?? 0) }}</td>
                        <td>US${{ number_format((float) ($used[$coupon->code]->discount ?? 0), 2) }}</td>
                        <td>{{ $coupon->max_uses ?? 'No limit' }}</td>
                        <td>{{ $coupon->expires_on?->format('j M Y') ?? 'No end date' }}</td>
                        <td><span @class(['tag', 'tag--ok' => $coupon->is_active && ! $expired, 'tag--off' => ! $coupon->is_active || $expired])>{{ ! $coupon->is_active ? 'Switched off' : ($expired ? 'Expired' : 'Active') }}</span></td>
                        <td class="actions">
                            <a href="{{ route('admin.coupons.edit', $coupon) }}">Edit</a>
                            <form method="post" action="{{ route('admin.coupons.destroy', $coupon) }}" onsubmit="return confirm('Delete this coupon? If it has been used it is switched off instead.')">
                                @csrf @method('delete')
                                <button class="link-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9">No coupons yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
