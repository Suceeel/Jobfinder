<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function initiateEsewa(Request $request)
    {
        $request->validate([
            'amount' => ['nullable', 'numeric', 'min:500'],
        ]);

        $amount = $request->input('amount', 500);
        $tx = 'CAAM-'.Str::upper(Str::random(12));

        $payment = Payment::create([
            'user_id' => $request->user()->id,
            'amount' => $amount,
            'transaction_id' => $tx,
            'status' => 'pending',
            'gateway_payload' => [
                'mode' => 'esewa_test',
                'esewa_merchant_code' => env('ESEWA_TEST_MERCHANT_CODE', 'EPAYTEST'),
            ],
        ]);

        return response()->json([
            'message' => 'eSewa test payment initiated.',
            'transaction_id' => $tx,
            'payment' => $payment,
        ]);
    }

    public function verifyEsewa(Request $request)
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'exists:payments,transaction_id'],
            'status' => ['required', 'in:success,failed'],
        ]);

        $payment = Payment::where('transaction_id', $data['transaction_id'])->firstOrFail();
        $payment->update(['status' => $data['status']]);

        if ($data['status'] === 'success') {
            $payment->user->update([
                'is_paid' => true,
                'status' => 'active',
            ]);
        }

        return response()->json([
            'message' => 'Payment verification completed (test mode).',
            'payment' => $payment->fresh(),
        ]);
    }
}
