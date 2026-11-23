<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAttendanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => [
                'required',
                'date_format:H:i',
                'before:new_clock_out',
            ],

            'new_clock_out' => [
                'required',
                'date_format:H:i',
                'after:new_clock_in',
            ],

            // 休憩（配列）のバリデーション
            'new_break_in.*' => [
                'nullable',
                'date_format:H:i',
                'required_with:new_break_out.*',
                'after:new_clock_in',
                'before:new_clock_out',
            ],

            'new_break_out.*' => [
                'nullable',
                'date_format:H:i',
                'required_with:new_break_in.*',
                'after:new_break_in.*',
                'before:new_clock_out',
            ],

            'comment' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages()
    {
        return [
            // 出勤時間と退勤息の前後関係エラー
            'new_clock_in.before' => '出勤時間もしくは退勤時間が不適切な値です',
            'new_clock_out.after' => '出勤時間もしくは退勤時間が不適切な値です',

            // 休憩開始時間が出勤前、または退勤後になっている場合
            'new_break_in.*.after' => '休憩時間が不適切な値です',
            'new_break_in.*.before' => '休憩時間が不適切な値です',

            // 休憩終了時間が退勤後になっている場合
            'new_break_out.*.before' => '休憩時間もしくは退勤時間が不適切な値です',

            // 備考欄が未入力の場合
            'comment.required' => '備考を記入してください',
            'comment.max' => '備考は255文字以内で記入してください',

            // --- その他 ---
            'new_clock_in.required' => '出勤時間を入力してください',
            'new_clock_in.date_format' => '出勤時間は「H:i」形式で入力してください',
            'new_clock_out.required' => '退勤時間を入力してください',
            'new_clock_out.date_format' => '退勤時間は「H:i」形式で入力してください',

            'new_break_in.*.date_format' => '休憩開始時間は「H:i」形式で入力してください',
            'new_break_in.*.required_with' => '休憩終了時間を入力する場合は休憩開始時間も入力してください',

            'new_break_out.*.date_format' => '休憩終了時間は「H:i」形式で入力してください',
            'new_break_out.*.required_with' => '休憩開始時間を入力する場合は休憩終了時間も入力してください',
            'new_break_out.*.after' => '休憩終了時間は休憩開始時間より後の時間を入力してください',
        ];

    }
}
