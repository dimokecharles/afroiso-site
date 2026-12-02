@extends('layouts.admin')
@section('title', $coupon->exists ? 'Edit coupon' : 'New coupon')

@section('content')
<div class="head">
    <h1>{{ $coupon->exists ? 'Edit coupon' : 'New coupon' }}</h1>
    <a class="btn btn--plain" href="{{ route('admin.coupons.index') }}">Back to coupons</a>
</div>
<div class="panel">
    <form method="post" action="{{ $coupon->exists ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="form">
        @csrf
        @if ($coupon->exists) @method('put') @endif
        <div class="field">
            <label for="code">Code</label>
            <input id="code" name="code" type="text" maxlength="40" value="{{ old('code', $coupon->code) }}" required>
            <small>What the customer types, for example EARLYBIRD or STAFF10. Letters and numbers only; it is saved in capitals.</small>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="type">Kind of discount</label>
                <select id="type" name="type">
                    <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percentage off</option>
                    <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount off (US$)</option>
                </select>
            </div>
            <div class="field">
                <label for="value">Amount</label>
                <input id="value" name="value" type="number" step="0.01" min="0.01" value="{{ old('value', $coupon->value) }}" required>
                <small>For a percentage, a number from 1 to 100. 100 makes the order free.</small>
            </div>
        </div>
        <div class="field">
            <label for="course_id">Limit to one course (optional)</label>
            <select id="course_id" name="course_id">
                <option value="">All courses and publications</option>
                @foreach ($courses as $course)
                    <option value="{{ $course->id }}" @selected((int) old('course_id', $coupon->course_id) === $course->id)>{{ $course->title }}</option>
                @endforeach
            </select>
        </div>
        <div class="form__row">
            <div class="field">
                <label for="max_uses">Number of uses allowed (optional)</label>
                <input id="max_uses" name="max_uses" type="number" min="1" value="{{ old('max_uses', $coupon->max_uses) }}" placeholder="No limit">
            </div>
            <div class="field">
                <label for="expires_on">Last day it can be used (optional)</label>
                <input id="expires_on" name="expires_on" type="date" value="{{ old('expires_on', $coupon->expires_on?->format('Y-m-d')) }}">
            </div>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))> Active: customers can use this code</label>
        <div class="form__actions"><button class="btn" type="submit">Save coupon</button></div>
    </form>
</div>
@endsection
