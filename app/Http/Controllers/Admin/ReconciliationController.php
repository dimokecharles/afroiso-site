<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Payment reconciliation: what was received and refunded between two dates, to check against the
 * bank or payment provider statement. The same rows can be downloaded as a spreadsheet (CSV) file.
 */
class ReconciliationController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);
        $rows = $this->rows($from, $to);

        $received = $rows->filter(fn (Order $order) => $this->inPeriod($order->paid_at, $from, $to));
        $refunded = $rows->filter(fn (Order $order) => $this->inPeriod($order->refunded_at, $from, $to));
        $placed = $rows->filter(fn (Order $order) => $this->inPeriod($order->created_at, $from, $to));

        return view('admin.orders.reconciliation', [
            'from' => $from,
            'to' => $to,
            'rows' => $rows,
            'receivedTotal' => (float) $received->sum('amount'),
            'receivedCount' => $received->count(),
            'refundedTotal' => (float) $refunded->sum('amount'),
            'refundedCount' => $refunded->count(),
            'pendingTotal' => (float) $placed->where('status', 'pending')->sum('amount'),
            'pendingCount' => $placed->where('status', 'pending')->count(),
            'failedCount' => $placed->where('status', 'failed')->count(),
            'byType' => collect(Order::TYPES)->map(fn ($label, $type) => ['label' => $label, 'count' => $received->where('type', $type)->count(), 'total' => (float) $received->where('type', $type)->sum('amount')]),
            'byGateway' => $received->groupBy(fn (Order $order) => $order->gateway ?: 'unknown')->map(fn (Collection $group) => ['count' => $group->count(), 'total' => (float) $group->sum('amount')])->sortKeys(),
        ]);
    }

    public function export(Request $request)
    {
        [$from, $to] = $this->period($request);
        $rows = $this->rows($from, $to);
        $name = 'afroiso-payments-' . $from->toDateString() . '-to-' . $to->toDateString() . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            // The marker below makes Excel read names with accents correctly.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['Reference', 'Type', 'For', 'Customer', 'Email', 'Organisation', 'Currency', 'Amount', 'Status', 'Placed', 'Paid', 'Refunded', 'Paid through', 'Provider reference'], ',', '"', '');

            foreach ($rows as $order) {
                fputcsv($out, array_map([$this, 'cell'], [
                    $order->reference, $order->typeLabel(), $order->description, $order->customer_name, $order->customer_email, $order->organisation,
                    $order->currency, number_format((float) $order->amount, 2, '.', ''), $order->statusLabel(),
                    $order->created_at->format('Y-m-d H:i'), $order->paid_at?->format('Y-m-d H:i'), $order->refunded_at?->format('Y-m-d H:i'),
                    $order->gateway, $order->gateway_reference,
                ]), ',', '"', '');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** The chosen dates, or this month so far. */
    private function period(Request $request): array
    {
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = isset($data['from']) ? Carbon::parse($data['from'])->startOfDay() : Carbon::today()->startOfMonth();
        $to = isset($data['to']) ? Carbon::parse($data['to'])->endOfDay() : Carbon::today()->endOfDay();

        return $to->lt($from) ? [$to->copy()->startOfDay(), $from->copy()->endOfDay()] : [$from, $to];
    }

    /** Every order placed, paid or refunded in the period. */
    private function rows(Carbon $from, Carbon $to): Collection
    {
        return Order::query()
            ->where(fn ($query) => $query->whereBetween('created_at', [$from, $to])->orWhereBetween('paid_at', [$from, $to])->orWhereBetween('refunded_at', [$from, $to]))
            ->orderBy('created_at')
            ->get();
    }

    private function inPeriod(?Carbon $date, Carbon $from, Carbon $to): bool
    {
        return $date !== null && $date->betweenIncluded($from, $to);
    }

    /** Spreadsheet programs run cells that start with = + - or @ as formulas; a leading apostrophe stops that. */
    private function cell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}
