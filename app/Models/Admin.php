<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Admin extends Model
{
    protected $table = 'admins';
    protected $fillable = ['name', 'email', 'password', 'showGrades', 'academic_year', 'code', 'current_semester'];

    public static function boot()
    {
        parent::boot();
        static::saving(function ($admin) {
            $email = $admin->email;
            if ($email) {
                // Check in Admins
                $existsInAdmins = Admin::where('email', $email)
                    ->where('id', '!=', $admin->id ?? 0)
                    ->exists();
                // Check in Doctors
                $existsInDoctors = \App\Models\Doctor::where('email', $email)->exists();
                // Check in Students
                $existsInStudents = \App\Models\Student::where('email', $email)->exists();
                if ($existsInAdmins || $existsInDoctors || $existsInStudents) {
                    throw new \Exception('Email already used by another user.');
                }
            }
        });
    }
}
