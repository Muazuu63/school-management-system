<?php

namespace Database\Seeders;

use App\Models\GradeScale;
use App\Models\Setting;
use Illuminate\Database\Seeder;

class SchoolFoundationSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'school_name' => 'Sunrise Model School',
            'tagline' => 'Modern Education, Strong Character, Digital Campus',
            'eiin' => '104521',
            'school_code' => 'SMS-2026',
            'address' => 'Mirpur-10, Dhaka-1216, Bangladesh',
            'phone' => '+880 1700-000000',
            'email' => 'info@sunriseschool.edu.bd',
            'established_year' => '1998',
            'notice_ticker' => 'Admissions are open for Academic Session 2026! Final Term Exam results are now published online.',
        ];

        foreach ($settings as $key => $value) {
            Setting::setValue($key, $value);
        }

        $scales = [
            ['letter' => 'A+', 'min_percent' => 80, 'max_percent' => 100, 'gpa_point' => 5.00, 'is_passing' => true],
            ['letter' => 'A',  'min_percent' => 70, 'max_percent' => 79.99, 'gpa_point' => 4.00, 'is_passing' => true],
            ['letter' => 'A-', 'min_percent' => 60, 'max_percent' => 69.99, 'gpa_point' => 3.50, 'is_passing' => true],
            ['letter' => 'B',  'min_percent' => 50, 'max_percent' => 59.99, 'gpa_point' => 3.00, 'is_passing' => true],
            ['letter' => 'C',  'min_percent' => 40, 'max_percent' => 49.99, 'gpa_point' => 2.00, 'is_passing' => true],
            ['letter' => 'D',  'min_percent' => 33, 'max_percent' => 39.99, 'gpa_point' => 1.00, 'is_passing' => true],
            ['letter' => 'F',  'min_percent' => 0,  'max_percent' => 32.99, 'gpa_point' => 0.00, 'is_passing' => false],
        ];

        foreach ($scales as $scale) {
            GradeScale::query()->updateOrCreate(['letter' => $scale['letter']], $scale);
        }
    }
}
