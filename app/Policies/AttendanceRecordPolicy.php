<?php

namespace App\Policies;

use App\Models\AttendanceRecord;
use App\Models\User;

class AttendanceRecordPolicy
{
    public function before(User $user, $ability)
    {
        // 管理者は全てのアクションを許可
        if ($user->admin_status) {
            return true;
        }
    }

    public function update(User $user, AttendanceRecord $attendanceRecord)
    {
        return $user->id === $attendanceRecord->user_id;
    }

    public function delete(User $user, AttendanceRecord $attendanceRecord)
    {
        return $user->id === $attendanceRecord->user_id;
    }
}
