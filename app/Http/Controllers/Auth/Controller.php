<?php

namespace App\Http\Controllers\Auth;

use App\Models\Admin;
use App\Models\Doctor;
use App\Models\Student;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * @OA\Post(
 *     path="/api/login",
 *     summary="Login user",
 *     description="Authenticate user and return JWT token",
 *     tags={"Authentication"},
 *     @OA\RequestBody(
 *         required=true,
 *         @OA\JsonContent(
 *             required={"code", "password"},
 *             @OA\Property(property="code", type="string", example="admin"),
 *             @OA\Property(property="password", type="string", example="admin")
 *         ),
 *     ),
 *     @OA\Response(
 *         response=200,
 *         description="Login successful",
 *         @OA\JsonContent(
 *             @OA\Property(property="message", type="string", example="Login successful"),
 *             @OA\Property(property="token", type="string"),
 *         )
 *     ),
 *     @OA\Response(
 *         response=404,
 *         description="User not found"
 *     ),
 *     @OA\Response(
 *         response=401,
 *         description="Invalid credentials"
 *     )
 * )
 */

class Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'password' => 'required|string',
        ]);

        $code = $request->input('code');
        $password = $request->input('password');

        $user = null;
        $table = null;

        // Admin login
        $user = Admin::where('code', $code)->first();
        if ($user && Hash::check($password, $user->password)) {
            $table = 'admins';
        } else {
            $user = null;
        }

        // Doctor login
        if (!$user) {
            $user = Doctor::where('code', $code)->first();
            if ($user && Hash::check($password, $user->password)) {
                $table = 'doctors';
            }
        }

        // Student login using password
        if (!$user) {
            $user = Student::where('code', $code)->first();
            if ($user && Hash::check($password, $user->password)) {
                $table = 'students';
            }
        }

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        $role = null;
        if ($table === 'admins') {
            $role = 'Admin';
        } elseif ($table === 'doctors') {
            $role = 'Doctor';
        } elseif ($table === 'students') {
            $role = 'Student';
        }

        $payload = [
            'id' => $user->id,
            'code' => $user->code,
            'name' => $user->name,
            'role' => $role,
            'iat' => time(),
            'exp' => time() + 3600 // 1 hour expiration for access token
        ];

        $jwt = JWT::encode($payload, env('JWT_SECRET'), 'HS256');

        return response()->json([
            'message' => 'Login successful',
            'token' => $jwt,
            'refresh_token' => $jwt, // Use the same JWT as the refresh token
            'role' => $role,
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/change-password",
     *     summary="Change user password",
     *     description="Change password for admin, doctor, or student",
     *     tags={"Authentication"},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"code", "old_password", "new_password", "role"},
     *             @OA\Property(property="code", type="string", example="DOC123"),
     *             @OA\Property(property="old_password", type="string", example="oldpassword123"),
     *             @OA\Property(property="new_password", type="string", example="newpassword123"),
     *             @OA\Property(property="new_password_confirmation", type="string", example="newpassword123"),
     *             @OA\Property(property="role", type="string", enum={"admin", "doctor", "student"}, example="doctor")
     *         ),
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Password changed successfully",
     *         @OA\JsonContent(
     *             @OA\Property(property="message", type="string", example="Password changed successfully")
     *         )
     *     ),
     *     @OA\Response(
     *         response=404,
     *         description="User not found"
     *     ),
     *     @OA\Response(
     *         response=401,
     *         description="Invalid old password"
     *     ),
     *     @OA\Response(
     *         response=422,
     *         description="Validation error"
     *     )
     * )
     */
    public function changePassword(Request $request)
    {
        $request->validate([
            'code' => 'required|string',
            'old_password' => 'required|string',
            'new_password' => 'required|string|min:6|confirmed',
            'role' => 'nullable|string|in:admin,doctor,student',
        ]);

        $code = $request->input('code');
        $oldPassword = $request->input('old_password');
        $newPassword = $request->input('new_password');
        $role = $request->input('role');

        $user = null;
        // إذا لم يتم إرسال الدور، حاول إيجاده تلقائياً (دكتور أو طالب أو أدمن)
        if (!$role) {
            $user = Admin::where('code', $code)->first();
            if ($user) {
                $role = 'admin';
            } else {
                $user = Doctor::where('code', $code)->first();
                if ($user) {
                    $role = 'doctor';
                } else {
                    $user = Student::where('code', $code)->first();
                    if ($user) {
                        $role = 'student';
                    }
                }
            }
        } else {
            // Find user based on role
            switch ($role) {
                case 'admin':
                    $user = Admin::where('code', $code)->first();
                    break;
                case 'doctor':
                    $user = Doctor::where('code', $code)->first();
                    break;
                case 'student':
                    $user = Student::where('code', $code)->first();
                    break;
            }
        }

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        // Validate old password for all roles using Hash::check
        if (!Hash::check($oldPassword, $user->password)) {
            return response()->json(['error' => 'Invalid old password'], 401);
        }
        // Always store new password as hash
        $user->password = Hash::make($newPassword);

        $user->save();
        
        return response()->json(['message' => 'Password changed successfully']);
    }
}