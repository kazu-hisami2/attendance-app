<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function attendanceRecords()
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    public function attendanceCorrectRequests()
    {
        return $this->hasMany(AttendanceCorrectRequest::class);
    }


    // 本日の勤怠レコードを取得するヘルパー
    public function todayAttendanceRecord()
    {
        return $this->attendanceRecords()
            ->where('date', Carbon::today()->toDateString())
            ->first();
    }

    /**
     * 勤怠状態のアクセサ ($user->attendance_status)
     */
    public function getAttendanceStatusAttribute(): string
    {
        // アクセスしたときの勤怠記録の取得
        $todayAttendance = $this->todayAttendanceRecord();

        if (! $todayAttendance) {
            return '勤務外';
        }

        if ($todayAttendance->clock_out !== null) {
            return '退勤済';
        }

        $latestBreak = $todayAttendance->attendanceBreaks()->latest()->first();
        if ($latestBreak && is_null($latestBreak->break_out)) {
            return '休憩中';
        }

        return '勤務中';
    }
}
