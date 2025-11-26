<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request)
{
    $request->validate([
        'name'            => 'required|string|max:255',
        'email'           => 'required|email|unique:users,email',
        'password'        => 'required|min:8|confirmed',
        'profile_picture' => 'nullable|image|mimes:jpeg,png,jpg,gif,webp|max:3048',
    ]);

    $user = User::create([
        'name'     => $request->name,
        'email'    => $request->email,
        'password' => bcrypt($request->password),
        'role'     => 'reader', // ← Explicit + safe
    ]);

    // Profile picture
    if ($request->hasFile('profile_picture')) {
        $path = $request->file('profile_picture')->store('profiles', 'public');
        $user->profile_picture = $path;
        $user->save();
    }

    $token = $user->createToken('auth_token')->plainTextToken;

    return response()->json([
        'message'      => 'Registration successful',
        'user'         => $user->only(['id', 'name', 'email', 'role', 'profile_picture']),
        'profile_picture_url' => $user->profile_picture
            ? asset('storage/' . $user->profile_picture)
            : null,
        'access_token' => $token,
        'token_type'   => 'Bearer',
    ], 201);
}

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        if (!$user || !Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $token = $user->createToken('auth_token')->plainTextToken;

        return response()->json([
            'message' => 'Login successful',
            'user' => $user,
            'access_token' => $token,
            'token_type' => 'Bearer',
        ]);
    }
 
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Logged out successfully']);
    }

    // NEW: View Profile
    public function profile(Request $request)
    {
        return response()->json([
            'user' => $request->user()->only([
                'id', 'name', 'email', 'role', 'profile_picture', 'created_at'
            ])
        ]);
    }

    // NEW: Update Profile
    public function updateProfile(Request $request)
    {
        $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'profile_picture' => 'sometimes|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        $user = $request->user();

        if ($request->filled('name')) {
            $user->name = $request->name;
        }

        if ($request->hasFile('profile_picture')) {
            if ($user->profile_picture) {
                \Storage::disk('public')->delete($user->profile_picture);
            }
            $user->profile_picture = $request->file('profile_picture')
                ->store('profiles', 'public');
        }

        $user->save();

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'created_at' => $user->created_at,
            'profile_picture' => $user->profile_picture 
                ? asset('storage/' . $user->profile_picture) 
                : null,
            // This gives: http://127.0.0.1:8000/storage/profiles/abc123.jpg
    ]
]);
    }
}