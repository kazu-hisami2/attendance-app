<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceCorrectRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'attendance_record_id',
        'status',
        'date',
        'new_clock_in',
        'new_clock_out',
        'comment',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceRecord()
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function proposalBreaks()
    {
        return $this->hasMany(ProposalBreak::class);
    }

    /*
    ** 申請状況のアクセサ
    */
    public function getApprovalStatusAttribute(): string
    {
        return match ($this->status) {
            1 => '承認待ち',
            default => '承認済み',
        };
    }
}
