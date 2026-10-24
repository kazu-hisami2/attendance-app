<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceCorrectRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'attendance_record_id',
        'status',
        'new_date',
        'new_clock_in',
        'new_clock_out',
        'comment',
    ];

    protected $casts = [
        'new_date' => 'date',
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

    public static function getFormattedApplications(int $userId): array
    {
        return self::where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($app) {
                return [
                    'id' => $app->id,
                    'approval_status' => $app->approval_status,
                    'date' => Carbon::parse($app->new_date)->format('n月j日'),
                    'comment' => $app->comment,
                    'application_date' => Carbon::parse($app->created_at)->format('Y/m/d H:i'),
                ];
            })
            ->toArray();
    }

    // 申請詳細のフォーマッタ
    public function getDetailData(): array
    {
        return [
            'id' => $this->id,
            'year' => Carbon::parse($this->new_date)->format('Y年'),
            'date' => Carbon::parse($this->new_date)->format('m月d日'),
            'clock_in' => $this->new_clock_in ? Carbon::parse($this->new_clock_in)->format('H:i') : '',
            'clock_out' => $this->new_clock_out ? Carbon::parse($this->new_clock_out)->format('H:i') : '',
            'comment' => $this->comment,

            // 提案された休憩データ
            'breaks' => $this->proposalBreaks->map(function ($break) {
                return [
                    'break_in' => $break->break_in ? Carbon::parse($break->break_in)->format('H:i') : '',
                    'break_out' => $break->break_out ? Carbon::parse($break->break_out)->format('H:i') : '',
                ];
            })->toArray(),

            // 承認待ちの場合は申請オブジェクトを渡し、Blade側で「承認待ちのため修正できません」を表示させる
            'application' => $this->status === 1 ? $this : null,
        ];
    }
}
