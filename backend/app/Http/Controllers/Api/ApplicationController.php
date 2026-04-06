<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\Request;

class ApplicationController extends Controller
{
    public function apply(Request $request)
    {
        $data = $request->validate([
            'job_id' => ['required', 'exists:jobs,id'],
            'cv' => ['required', 'file', 'mimes:pdf,doc,docx', 'max:5120'],
            'message' => ['nullable', 'string'],
        ]);

        $job = Job::findOrFail($data['job_id']);
        if ($job->status !== 'approved') {
            return response()->json(['message' => 'Job is not open.'], 422);
        }

        $cvPath = $request->file('cv')->store('cvs', 'public');
        $application = Application::create([
            'job_id' => $job->id,
            'user_id' => $request->user()->id,
            'cv' => $cvPath,
            'message' => $data['message'] ?? null,
        ]);

        return response()->json($application, 201);
    }

    public function companyApplications(Request $request)
    {
        $company = $request->user()->company;
        $applications = Application::with(['user', 'job'])
            ->whereHas('job', fn ($q) => $q->where('company_id', $company->id))
            ->latest()
            ->get();

        return response()->json($applications);
    }

    public function myApplications(Request $request)
    {
        return response()->json(
            Application::with('job.company')->where('user_id', $request->user()->id)->latest()->get()
        );
    }

    public function shortlist(Request $request, int $id)
    {
        $app = Application::with('job')->findOrFail($id);
        abort_if($app->job->company_id !== $request->user()->company?->id, 403);
        $app->update(['status' => 'shortlisted']);

        return response()->json($app);
    }

    public function downloadCv(int $id)
    {
        $app = Application::with('job')->findOrFail($id);
        return Storage::disk('public')->download($app->cv);
    }
}
