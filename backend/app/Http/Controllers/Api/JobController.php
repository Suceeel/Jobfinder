<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Job;
use App\Models\SavedJob;
use Illuminate\Http\Request;

class JobController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $fullAccess = $user && $user->role === 'job_seeker' && $user->is_paid && $user->status === 'active';

        $jobs = Job::with('company')->where('status', 'approved')->latest()->get()->map(function (Job $job) use ($fullAccess) {
            if ($fullAccess) {
                return $job;
            }

            return [
                'id' => $job->id,
                'title' => $job->title,
                'location' => $job->location,
                'status' => $job->status,
                'description_preview' => mb_substr($job->description, 0, 100).'...',
            ];
        });

        return response()->json($jobs);
    }

    public function store(Request $request)
    {
        $company = $request->user()->company;
        abort_if(! $company, 403, 'Company profile required.');

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'location' => ['required', 'string', 'max:255'],
        ]);

        $job = Job::create([...$data, 'company_id' => $company->id, 'status' => 'pending']);
        return response()->json($job, 201);
    }

    public function show(Request $request, int $id)
    {
        $job = Job::with('company')->findOrFail($id);
        $user = $request->user();

        if (! $user || $user->role !== 'job_seeker' || ! $user->is_paid || $user->status !== 'active') {
            return response()->json([
                'id' => $job->id,
                'title' => $job->title,
                'location' => $job->location,
                'description_preview' => mb_substr($job->description, 0, 100).'...',
                'paywall' => true,
            ]);
        }

        return response()->json($job);
    }

    public function update(Request $request, int $id)
    {
        $job = Job::findOrFail($id);
        abort_if($job->company_id !== $request->user()->company?->id, 403);

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'max:255'],
            'description' => ['sometimes', 'string'],
            'salary' => ['nullable', 'numeric', 'min:0'],
            'location' => ['sometimes', 'string', 'max:255'],
            'status' => ['sometimes', 'in:pending,approved,rejected'],
        ]);

        $job->update($data);
        return response()->json($job);
    }

    public function destroy(Request $request, int $id)
    {
        $job = Job::findOrFail($id);
        abort_if($job->company_id !== $request->user()->company?->id, 403);
        $job->delete();

        return response()->json(['message' => 'Deleted.']);
    }

    public function save(Request $request, int $id)
    {
        $job = Job::findOrFail($id);
        $saved = SavedJob::firstOrCreate([
            'job_id' => $job->id,
            'user_id' => $request->user()->id,
        ]);

        return response()->json($saved, 201);
    }

    public function unsave(Request $request, int $id)
    {
        SavedJob::where('job_id', $id)->where('user_id', $request->user()->id)->delete();
        return response()->json(['message' => 'Removed from saved jobs.']);
    }

    public function saved(Request $request)
    {
        $jobs = Job::whereIn(
            'id',
            SavedJob::where('user_id', $request->user()->id)->pluck('job_id')
        )->with('company')->latest()->get();

        return response()->json($jobs);
    }
}
