<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Job;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function users()
    {
        return response()->json(User::latest()->get());
    }

    public function companies()
    {
        return response()->json(Company::with('user')->latest()->get());
    }

    public function approveCompany(Request $request)
    {
        $data = $request->validate(['company_id' => ['required', 'exists:companies,id']]);
        $company = Company::with('user')->findOrFail($data['company_id']);
        $company->update(['verified' => true]);
        $company->user->update(['status' => 'active']);

        return response()->json(['message' => 'Company approved.', 'company' => $company->fresh('user')]);
    }

    public function verifyPayment(Request $request)
    {
        $data = $request->validate([
            'transaction_id' => ['required', 'exists:payments,transaction_id'],
            'status' => ['required', 'in:success,failed'],
        ]);

        $payment = Payment::where('transaction_id', $data['transaction_id'])->firstOrFail();
        $payment->update(['status' => $data['status']]);

        if ($data['status'] === 'success') {
            $payment->user->update(['is_paid' => true, 'status' => 'active']);
        }

        return response()->json($payment->fresh());
    }

    public function analytics()
    {
        return response()->json([
            'total_users' => User::count(),
            'total_companies' => Company::count(),
            'total_jobs' => Job::count(),
            'approved_jobs' => Job::where('status', 'approved')->count(),
            'revenue' => Payment::where('status', 'success')->sum('amount'),
        ]);
    }
}
