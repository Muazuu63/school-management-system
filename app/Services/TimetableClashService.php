<?php

namespace App\Services;

use App\Models\Timetable;

class TimetableClashService
{
    public function findClash(
        int $academicYearId,
        int $sectionId,
        int $employeeId,
        string $dayOfWeek,
        string $startTime,
        string $endTime,
        ?string $room = null,
        ?int $ignoreId = null
    ): ?string {
        $base = Timetable::query()
            ->where('academic_year_id', $academicYearId)
            ->where('day_of_week', $dayOfWeek)
            ->where('start_time', '<', $endTime)
            ->where('end_time', '>', $startTime)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId));

        if ((clone $base)->where('section_id', $sectionId)->exists()) {
            return 'This class section already has a scheduled period during that time.';
        }

        if ((clone $base)->where('employee_id', $employeeId)->exists()) {
            return 'The selected teacher is already teaching another class during that time.';
        }

        if ($room && (clone $base)->where('room', $room)->exists()) {
            return "Room {$room} is already occupied during that time.";
        }

        return null;
    }
}
