<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Support\Hospital;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class Paystack
{
    public function initialize(Invoice $invoice): string
    {
        $client = $this->client();
        $payment = DB::transaction(function () use ($invoice) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);
            $outstanding = $invoice->total_minor - $invoice->paid_minor;

            if ($outstanding <= 0) {
                throw ValidationException::withMessages(['payment' => 'This invoice is already paid.']);
            }
            $pending = $invoice->payments()->where('provider', 'paystack')->where('status', 'pending')->first();
            if ($pending) {
                return $pending;
            }

            return $invoice->payments()->create(['reference' => 'HMS-'.Str::uuid(), 'status' => 'pending',
                'provider' => 'paystack', 'amount_minor' => $outstanding]);
        }, 3);

        if ($payment->checkout_url) {
            return $payment->checkout_url;
        }
        if (! $payment->wasRecentlyCreated) {
            throw ValidationException::withMessages(['payment' => 'Checkout is pending. Check the payment status or contact billing for assistance.']);
        }

        try {
            $response = $client->post('transaction/initialize', [
                'email' => $invoice->patient->user->email, 'amount' => (string) $payment->amount_minor,
                'currency' => 'NGN', 'reference' => $payment->reference, 'callback_url' => route('paystack.callback'),
            ]);
        } catch (ConnectionException) {
            throw ValidationException::withMessages(['payment' => 'The payment provider did not respond. Check the pending payment status before retrying.']);
        }
        $url = $response->json('data.authorization_url');
        if ($response->successful() && $response->json('status') === true && is_string($url)
            && parse_url($url, PHP_URL_SCHEME) === 'https' && parse_url($url, PHP_URL_HOST) === 'checkout.paystack.com') {
            Payment::whereKey($payment->id)->where('status', 'pending')->update(['checkout_url' => $url]);

            return $url;
        }
        if ($response->clientError() && $response->json('status') === false) {
            Payment::whereKey($payment->id)->where('status', 'pending')->update(['status' => 'failed']);
        }
        throw ValidationException::withMessages(['payment' => 'Paystack checkout could not be opened. Check the pending payment before retrying.']);
    }

    public function verify(string $reference): Payment
    {
        $payment = Payment::where('provider', 'paystack')->where('reference', $reference)->firstOrFail();
        if ($payment->status === 'verified') {
            return $payment;
        }

        try {
            $response = $this->client()->get('transaction/verify/'.rawurlencode($reference));
        } catch (ConnectionException) {
            return $payment;
        }
        $data = $response->json('data');
        if (! $response->successful() || $response->json('status') !== true || ! is_array($data)
            || ($data['reference'] ?? null) !== $reference || ($data['currency'] ?? null) !== 'NGN'
            || (string) ($data['amount'] ?? '') !== (string) $payment->amount_minor) {
            return $payment;
        }
        if (in_array($data['status'] ?? null, ['failed', 'abandoned', 'reversed'], true)) {
            Payment::whereKey($payment->id)->where('status', 'pending')->update(['status' => 'failed']);

            return $payment->refresh();
        }
        if (($data['status'] ?? null) !== 'success' || empty($data['id'])) {
            return $payment;
        }

        return DB::transaction(function () use ($payment, $data) {
            $invoice = Invoice::lockForUpdate()->findOrFail($payment->invoice_id);
            $payment = Payment::lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === 'verified') {
                return $payment;
            }
            $payment->update(['status' => 'verified', 'provider_id' => (string) $data['id'], 'verified_at' => now(), 'checkout_url' => null]);
            $paid = $invoice->paid_minor + $payment->amount_minor;
            $invoice->update(['paid_minor' => $paid, 'status' => $paid >= $invoice->total_minor ? 'paid' : 'partial']);
            Hospital::audit('payment.verified', $payment);
            Hospital::notify($invoice->patient->user, 'Your online payment was verified.', 'billing');

            return $payment;
        }, 3);
    }

    public function signed(Request $request): bool
    {
        $body = $request->getContent();
        $secret = config('hospital.paystack_webhook_secret');
        $keyId = config('hospital.paystack_webhook_key_id');
        if ($secret) {
            $header = (string) $request->header('Paystack-Signature');
            preg_match('/(?:^|,)\s*t=(\d{1,12})(?:,|$)/', $header, $timestamp);
            if (! isset($timestamp[1]) || abs(time() - (int) $timestamp[1]) > 300 || ! $keyId) {
                return false;
            }
            $hash = hash_hmac('sha512', $timestamp[1].'.'.$body, $secret);
            foreach (explode(',', $header) as $candidate) {
                if (hash_equals("v1=$keyId:$hash", trim($candidate))) {
                    return true;
                }
            }

            return false;
        }
        $key = config('hospital.paystack_key');

        return $key && hash_equals(hash_hmac('sha512', $body, $key), (string) $request->header('X-Paystack-Signature'));
    }

    private function client()
    {
        abort_unless(config('hospital.paystack_key'), 503, 'Online payments are unavailable.');

        return Http::baseUrl('https://api.paystack.co/')->withToken(config('hospital.paystack_key'))
            ->acceptJson()->connectTimeout(5)->timeout(12);
    }
}
