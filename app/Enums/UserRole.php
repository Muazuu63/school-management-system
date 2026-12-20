<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';
    case Teacher = 'teacher';
    case Student = 'student';
    case Parent = 'parent';
    case Accountant = 'accountant';
    case Librarian = 'librarian';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super Admin',
            self::Admin => 'Administrator',
            self::Teacher => 'Teacher',
            self::Student => 'Student',
            self::Parent => 'Parent / Guardian',
            self::Accountant => 'Accountant',
            self::Librarian => 'Librarian',
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this) {
            self::SuperAdmin => 'superadmin.dashboard',
            self::Admin => 'admin.dashboard',
            self::Teacher => 'teacher.dashboard',
            self::Student => 'student.dashboard',
            self::Parent => 'parent.dashboard',
            self::Accountant => 'accountant.dashboard',
            self::Librarian => 'librarian.dashboard',
        };
    }

    public function portal(): string
    {
        return match ($this) {
            self::Student, self::Parent => 'portal',
            default => 'staff',
        };
    }

    public static function staffValues(): array
    {
        return [
            self::SuperAdmin->value,
            self::Admin->value,
            self::Teacher->value,
            self::Accountant->value,
            self::Librarian->value,
        ];
    }

    public static function portalValues(): array
    {
        return [
            self::Student->value,
            self::Parent->value,
        ];
    }
}
