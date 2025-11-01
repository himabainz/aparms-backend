<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Hash;
use App\Models\Student;
use App\Models\Doctor;

class ForgotPasswordController extends Controller
{
    public function sendNewPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email'
        ]);

        // ابحث في الطلاب أولاً
        $user = Student::where('email', $request->email)->first();
        $role = 'student';

        // إذا لم يوجد في الطلاب، ابحث في الدكاترة
        if (!$user) {
            $user = Doctor::where('email', $request->email)->first();
            $role = 'doctor';
        }

        // إذا لم يوجد في الدكاترة، ابحث في الأدمن
        if (!$user) {
            $user = \App\Models\Admin::where('email', $request->email)->first();
            $role = 'admin';
        }

        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Email not found.'], 404);
        }

        // أنشئ باسورد عشوائي
        $newPassword = substr(str_shuffle('abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789'), 0, 8);

        // حدث الباسورد في الداتا بيز
        $user->password = Hash::make($newPassword);
        $user->save();

        // أرسل الباسورد الجديد على الإيميل الموجود في الداتا بيز
        Mail::raw("Your new password is: $newPassword\nPlease change it after login.", function ($message) use ($user) {
            $message->to($user->email)
                    ->subject('Your New Password');
        });

        return response()->json(['success' => true, 'message' => 'New password sent to your email.']);
    }
}
