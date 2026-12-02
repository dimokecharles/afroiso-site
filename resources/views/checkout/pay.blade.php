@extends('layouts.app')
@section('title', $order->isPaid() ? 'Payment received' : 'Payment')
@section('robots', 'noindex, nofollow')

@section('content')
<section class="page-head page-head--about">
    <div class="container">
        <div class="eyebrow eyebrow--light">{{ $order->typeLabel() }}</div>
        <h1>{{ $order->isPaid() ? 'Payment received' : 'Payment' }}</h1>
        <p>Reference {{ $order->reference }}</p>
    </div>
</section>
<section class="section">
    <div class="container narrow">
        @if (session('status'))
            <div class="form-ok" role="status">{{ session('status') }}</div>
        @endif
        @if ($order->type !== 'invoice')
            <ol class="checkout-steps" aria-label="Steps">
                <li class="is-done"><span>1</span>Your details</li>
                <li @class(['is-current' => ! $order->isPaid(), 'is-done' => $order->isPaid()])><span>2</span>Payment</li>
                <li @class(['is-current' => $order->isPaid()])><span>3</span>Confirmation</li>
            </ol>
        @endif

        @if ($order->isPaid())
            <div class="cert" role="status">
                <div class="cert__seal">
                    <i class="fa-solid fa-circle-check" aria-hidden="true"></i>
                    <h2>Thank you. Your payment was received.</h2>
                    <p>A receipt has been sent to {{ $order->customer_email }}.</p>
                </div>
                <dl class="cert__facts">
                    <div><dt>Reference</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>For</dt><dd>{{ $order->description }}</dd></div>
                    <div><dt>Amount paid</dt><dd>{{ $order->amountLabel() }}{{ $order->coupon_code ? ' (coupon ' . $order->coupon_code . ', US$' . number_format((float) $order->discount, 2) . ' off)' : '' }}</dd></div>
                    <div><dt>Paid on</dt><dd>{{ $order->paid_at?->format('j F Y, H:i') }}</dd></div>
                </dl>
            </div>
            @if ($order->type === 'team' && $order->teamPurchase)
                <p class="pay-note">Your team package is ready. Give each seat to a member of your team from your private team page. We also emailed you this link.</p>
                <p><a class="btn btn--accent btn--cut" href="{{ $order->teamPurchase->manageUrl() }}">Open my team page<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></p>
            @elseif ($order->type === 'enrolment')
                <p class="pay-note">Your place on the course is confirmed. Our office will send you the joining details before the start date.</p>
            @elseif ($order->type === 'publication')
                <p class="pay-note">Our office will send your publication to {{ $order->customer_email }}.</p>
            @endif
        @elseif ($order->status === 'refunded')
            <div class="vnotice" role="status">
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                <div>
                    <h2>This payment was refunded</h2>
                    <p>{{ $order->amountLabel() }} for {{ $order->description }} was refunded{{ $order->refunded_at ? ' on ' . $order->refunded_at->format('j F Y') : '' }}. For questions, contact our office and quote reference {{ $order->reference }}.</p>
                    <a class="btn btn--primary btn--cut" href="{{ route('contact', ['subject' => 'Order ' . $order->reference]) }}">Contact our office</a>
                </div>
            </div>
        @elseif ($order->status === 'cancelled')
            <div class="vnotice" role="status">
                <i class="fa-solid fa-ban" aria-hidden="true"></i>
                <div>
                    <h2>This order was cancelled</h2>
                    <p>If you think this is a mistake, contact our office and quote reference {{ $order->reference }}.</p>
                    <a class="btn btn--primary btn--cut" href="{{ route('contact', ['subject' => 'Order ' . $order->reference]) }}">Contact our office</a>
                </div>
            </div>
        @else
            @if ($order->status === 'failed')
                <div class="form-error" role="alert">The payment did not go through and you have not been charged. You can try again below.</div>
            @endif

            <div class="pay-card">
                <dl class="cert__facts">
                    <div><dt>Reference</dt><dd>{{ $order->reference }}</dd></div>
                    <div><dt>For</dt><dd>{{ $order->description }}</dd></div>
                    <div><dt>Name</dt><dd>{{ $order->customer_name }}</dd></div>
                    @if ($order->organisation)
                        <div><dt>Organisation</dt><dd>{{ $order->organisation }}</dd></div>
                    @endif
                    @if ((float) $order->discount > 0)
                        <div><dt>Price</dt><dd>US${{ number_format($order->listAmount(), 2) }}</dd></div>
                        <div><dt>Coupon {{ $order->coupon_code }}</dt><dd>&minus; US${{ number_format((float) $order->discount, 2) }}</dd></div>
                    @endif
                    <div class="pay-card__total"><dt>Amount to pay</dt><dd>{{ $order->amountLabel() }}</dd></div>
                </dl>

                @if (! in_array($order->type, ['invoice', 'team'], true))
                    <form method="post" action="{{ route('pay.coupon', ['order' => $order->token]) }}" class="pay-coupon">
                        @csrf
                        @if ($order->coupon_code)
                            <p>Coupon <strong>{{ $order->coupon_code }}</strong> is applied.</p>
                            <button class="pay-coupon__remove" type="submit" name="remove" value="1">Remove</button>
                        @else
                            <label for="code">Coupon code</label>
                            <input id="code" name="code" type="text" maxlength="40" value="{{ old('code') }}" autocomplete="off">
                            <button class="btn btn--outline btn--cut" type="submit">Apply</button>
                        @endif
                    </form>
                    @error('code')
                        <p class="form-error" role="alert">{{ $message }}</p>
                    @enderror
                @endif

                @if ((float) $order->amount <= 0 && $order->coupon_code)
                    <div class="pay-card__actions">
                        <p><strong>Nothing to pay.</strong> Your coupon covers the full price.</p>
                        <form method="post" action="{{ route('pay.free', ['order' => $order->token]) }}">
                            @csrf
                            <button class="btn btn--accent btn--cut" type="submit">Complete my order<i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                        </form>
                    </div>
                @elseif ($gateway === 'test')
                    <div class="pay-card__actions">
                        <p class="pay-card__test"><strong>Test payment.</strong> The real payment provider is not connected yet. On this UAT site these buttons stand in for it, and no money moves.</p>
                        <form method="post" action="{{ route('pay.process', ['order' => $order->token]) }}">
                            @csrf
                            <button class="btn btn--accent btn--cut" type="submit" name="outcome" value="success">Pay {{ $order->amountLabel() }} (test)<i class="fa-solid fa-lock" aria-hidden="true"></i></button>
                            <button class="btn btn--outline btn--cut" type="submit" name="outcome" value="fail">Simulate a failed payment</button>
                        </form>
                    </div>
                @else
                    <div class="pay-card__actions">
                        <p><strong>Online payment is being set up.</strong> Your details are saved under reference {{ $order->reference }}. Our office will contact you at {{ $order->customer_email }} with the payment details.</p>
                        <a class="btn btn--primary btn--cut" href="{{ route('contact', ['subject' => 'Payment for ' . $order->reference]) }}">Contact our office</a>
                    </div>
                @endif
            </div>
            @if ((float) $order->amount > 0)
                <div class="pay-transfer">
                    <h2>Paying by bank transfer?</h2>
                    @if (\App\Support\SiteText::get('payments.bank_details'))
                        <div class="pay-transfer__bank">{!! nl2br(e(\App\Support\SiteText::get('payments.bank_details'))) !!}</div>
                        <p>Use <strong>{{ $order->reference }}</strong> as the payment reference, then upload your proof of payment here.</p>
                    @else
                        <p>Ask our office for the bank details, use <strong>{{ $order->reference }}</strong> as the payment reference, then upload your proof of payment here.</p>
                    @endif
                    @if ($order->proof_path)
                        <p class="form-ok" role="status">We received your proof of payment ({{ $order->proof_name }}) on {{ $order->proof_uploaded_at?->format('j F Y, H:i') }}. We will confirm once it has been checked. You can upload a different file to replace it.</p>
                    @endif
                    @error('proof')
                        <p class="form-error" role="alert">{{ $message }}</p>
                    @enderror
                    <form method="post" action="{{ route('pay.proof', ['order' => $order->token]) }}" enctype="multipart/form-data" class="pay-transfer__form">
                        @csrf
                        <div class="field field--file">
                            <label for="proof">Proof of payment <em>PDF or a clear photo (JPG or PNG), up to 4 MB</em></label>
                            <input id="proof" name="proof" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                        </div>
                        <button class="btn btn--primary btn--cut" type="submit">Upload proof of payment</button>
                    </form>
                </div>
            @endif
            <p class="pay-note">Keep this page's address if you want to come back and pay later. It is private to this order.</p>
        @endif
    </div>
</section>
@endsection
