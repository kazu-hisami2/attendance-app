<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Application extends Model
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

    // 申請日時の取得
    public function getApplicationDateAttribute(): string
    {
        return $this->created_at;
    }

    // 出退勤をH:i形式にするアクセサ
    public function getNewClockInAttribute($value): string
    {
        return $value ? substr($value, 0, 5) : null;
    }

    public function getNewClockOutAttribute($value): string
    {
        return $value ? substr($value, 0, 5) : null;
    }

    /**
     * 指定ユーザーの修正申請一覧を表示用に整形して返す
     *
     * 作成日時の降順で取得し、日付フォーマットやステータスを配列化する。
     *
     * @param  int  $userId
     * @return array<int, array<string, mixed>>
     */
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
                    'application_date' => Carbon::parse($app->application_date)->format('Y/m/d H:i'),
                ];
            })->toArray();
    }

    /**
     * 申請詳細画面向けの表示用データを整形して返す
     *
     * 修正予定の勤怠・休憩データに加え、承認待ち（status === 1）時は自身を返す。
     *
     * @return array<string, mixed>
     */
    public function getDetailData(): array
    {
        return [
            'id' => $this->id,
            'year' => Carbon::parse($this->new_date)->format('Y年'),
            'date' => Carbon::parse($this->new_date)->format('m月d日'),
            'clock_in' => $this->new_clock_in,
            'clock_out' => $this->new_clock_out,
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
