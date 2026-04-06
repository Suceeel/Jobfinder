<?php

namespace App\Http\Controllers\Api;

use App\Models\Company;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use App\Models\User;

class AuthController extends Controller
{
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
            'role' => ['required', 'in:company,job_seeker'],
            'company_name' => ['nullable', 'required_if:role,company', 'string', 'max:255'],
            'company_description' => ['nullable', 'string'],
        ]);

        $status = $data['role'] === 'company' ? 'pending_approval' : 'pending_payment';
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'status' => $status,
            'is_paid' => false,
        ]);

        if ($user->role === 'company') {
            Company::create([
                'user_id' => $user->id,
                'name' => $data['company_name'],
                'description' => $data['company_description'] ?? null,
                'verified' => false,
            ]);
        }

        return response()->json([
            'message' => 'Registration successful.',
            'user' => $user,
        ], 201);
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();
        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        if ($user->role === 'job_seeker' && (! $user->is_paid || $user->status !== 'active')) {
            return response()->json(['message' => 'Payment required before login.'], 403);
        }

        if ($user->role === 'company' && $user->status !== 'active') {
            return response()->json(['message' => 'Company not approved yet.'], 403);
        }

        $token = $user->createToken('api-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }
}
