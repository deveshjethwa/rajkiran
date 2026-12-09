<?php

namespace App\Support;

use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf as DomPdf;
use Illuminate\Http\Response;

/**
 * Renders the printable documents (invoices, receipts, measurement sheets).
 */
class Pdf
{
    public static function invoice(Invoice $invoice, bool $download = false): Response
    {
        $invoice->load(['order.items.category', 'order.payments', 'customer']);

        return self::output('pdf.invoice', ['invoice' => $invoice, 'order' => $invoice->order], 'Invoice-'.str_replace('/', '-', $invoice->invoice_number), $download);
    }

    public static function orderReceipt(Order $order, bool $download = false): Response
    {
        $order->load(['items.category', 'items.measurement', 'customer', 'payments', 'tailor']);

        return self::output('pdf.order', ['order' => $order], 'Order-'.$order->order_number, $download);
    }

    public static function paymentReceipt(Payment $payment, bool $download = false): Response
    {
        $payment->load(['order', 'customer', 'receiver']);

        return self::output('pdf.payment', ['payment' => $payment], 'Receipt-'.$payment->receipt_number, $download);
    }

    public static function measurement(Measurement $measurement, ?string $unit = null, bool $download = false): Response
    {
        $measurement->load(['customer', 'takenBy']);
        $unit = in_array($unit, ['in', 'cm'], true) ? $unit : $measurement->unit;

        return self::output('pdf.measurement', ['measurement' => $measurement, 'unit' => $unit], 'Measurement-'.$measurement->customer->customer_code.'-'.$measurement->id, $download);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function report(array $data, string $filename): Response
    {
        return DomPdf::loadView('pdf.report', $data)->setPaper('a4', count($data['report']['columns']) > 6 ? 'landscape' : 'portrait')->download($filename.'.pdf');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected static function output(string $view, array $data, string $filename, bool $download): Response
    {
        $pdf = DomPdf::loadView($view, $data + ['settings' => app(Settings::class)])->setPaper('a4');

        return $download ? $pdf->download($filename.'.pdf') : $pdf->stream($filename.'.pdf');
    }
}
