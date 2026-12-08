<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Payment;
use App\Services\Paystack;
use App\Support\Hospital;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillingController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate(['status' => 'nullable|in:outstanding,partial,paid', 'q' => 'nullable|string|max:60']);
        $invoices = $this->invoices($request)->with('patient')
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where(fn ($query) => $query->where('number', $term)
                ->orWhereHas('patient', fn ($query) => $query->whereLike('name', "%$term%"))))
            ->latest()->paginate(15)->withQueryString();
        $payments = Payment::whereIn('invoice_id', $this->invoices($request)->select('id'))->where('status', 'verified')
            ->latest('verified_at')->paginate(12, pageName: 'payments')->withQueryString();

        return view('portal.billing', compact('invoices', 'payments'));
    }

    public function form(Request $request)
    {
        $patient = $request->filled('patient_id') ? Patient::findOrFail($request->integer('patient_id')) : null;

        return view('portal.invoice-form', compact('patient'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'patient_id' => 'required|exists:patients,id', 'due_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'items' => 'required|array|min:1|max:30', 'items.*' => 'array:description,quantity,unit',
            'items.*.description' => 'required|string|max:200', 'items.*.quantity' => 'required|integer|between:1,1000',
            'items.*.unit' => 'required|regex:/^\d{1,8}(\.\d{1,2})?$/|numeric|gt:0',
        ]);
        $items = collect($data['items'])->map(fn ($item) => ['description' => $item['description'],
            'quantity' => $item['quantity'], 'unit_minor' => self::minor($item['unit'])]);
        $invoice = DB::transaction(function () use ($data, $items) {
            $invoice = Invoice::create(['patient_id' => $data['patient_id'], 'number' => 'INV-'.Str::upper(Str::random(16)),
                'due_date' => $data['due_date'], 'total_minor' => $items->sum(fn ($item) => $item['quantity'] * $item['unit_minor'])]);
            $invoice->items()->createMany($items->all());
            Hospital::audit('invoice.created', $invoice);
            Hospital::notify($invoice->patient->user, 'A new invoice is available.', 'billing');

            return $invoice;
        });

        return redirect()->route('invoices.show', $invoice)->with('status', 'Invoice created.');
    }

    public function show(Request $request, Invoice $invoice)
    {
        $invoice = $this->invoices($request)->with('items', 'patient', 'payments')->findOrFail($invoice->id);
        Hospital::audit('invoice.viewed', $invoice);

        return view('portal.invoice', compact('invoice'));
    }

    public function offline(Request $request, Invoice $invoice)
    {
        $data = $request->validate(['amount' => 'required|regex:/^\d{1,10}(\.\d{1,2})?$/|numeric|gt:0',
            'provider' => 'required|in:cash,transfer', 'reference' => 'required|alpha_dash|max:60|unique:payments,reference']);
        DB::transaction(function () use ($data, $invoice) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $amount = self::minor($data['amount']);
            if ($amount > $invoice->total_minor - $invoice->paid_minor || $invoice->payments()->where('status', 'pending')->exists()) {
                throw ValidationException::withMessages(['amount' => 'Check the outstanding balance and resolve any pending online payment first.']);
            }
            $payment = $invoice->payments()->create(['reference' => $data['reference'], 'provider' => $data['provider'],
                'amount_minor' => $amount, 'status' => 'verified', 'verified_at' => now()]);
            $paid = $invoice->paid_minor + $amount;
            $invoice->update(['paid_minor' => $paid, 'status' => $paid === $invoice->total_minor ? 'paid' : 'partial']);
            Hospital::audit('payment.recorded', $payment);
            Hospital::notify($invoice->patient->user, 'A payment was posted to your invoice.', 'billing');
        }, 3);

        return back()->with('status', 'Payment recorded.');
    }

    public function receipt(Request $request, Payment $payment)
    {
        abort_unless($payment->status === 'verified', 404);
        $invoice = $this->invoices($request)->with('patient')->findOrFail($payment->invoice_id);
        Hospital::audit('payment.receipt_viewed', $payment);

        return view('portal.receipt', compact('invoice', 'payment'));
    }

    public function checkout(Request $request, Invoice $invoice, Paystack $paystack)
    {
        $invoice = $this->invoices($request)->findOrFail($invoice->id);

        return redirect()->away($paystack->initialize($invoice));
    }

    public function callback(Request $request, Paystack $paystack)
    {
        $data = $request->validate(['reference' => 'required|alpha_dash|max:80']);
        $payment = Payment::where('reference', $data['reference'])->whereIn('invoice_id', $this->invoices($request)->select('id'))->firstOrFail();
        $payment = $paystack->verify($payment->reference);

        return redirect()->route('invoices.show', $payment->invoice_id)
            ->with('status', $payment->status === 'verified' ? 'Payment verified.' : 'Payment has yet to be verified.');
    }

    public function webhook(Request $request, Paystack $paystack)
    {
        abort_unless($paystack->signed($request), 401);
        $reference = $request->input('data.reference');
        if ($request->input('event') === 'charge.success' && is_string($reference)
            && Payment::where('reference', $reference)->where('provider', 'paystack')->exists()) {
            abort_unless($paystack->verify($reference)->status === 'verified', 503);
        }

        return response('', 200);
    }

    private function invoices(Request $request)
    {
        return Invoice::query()->when($request->user()->role === 'patient',
            fn ($query) => $query->whereHas('patient', fn ($patient) => $patient->where('user_id', $request->user()->id)));
    }

    private static function minor(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
}
