// tinkerでのデータ投入とアクセサ確認用

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use App\Models\AttendanceCorrectRequest;
use App\Models\ProposalBreak;

$user = User::create([
    'name'=>'staff',
    'email'=>'staff@example.com',
    'password'=>bcrypt('staff'),
]);

$attendance = AttendanceRecord::create([
    'user_id' => $user->id,
    'date' => '26-10-15',
    'clock_in' => '09:00:00',
]);

$attendanceBreak = AttendanceBreak::create([
    'user_id' => $attendance->user_id,
    'attendance_record_id' => $attendance->id,
    'break_in' => '12:00:00',
]);

$application = AttendanceCorrectRequest::create([
    'user_id' => $user->id,
    'attendance_record_id' => $attendance->id,
    'status' => 1,
    'date' => $attendance->date,
    'new_clock_in' => '09:00:00',
    'new_clock_out' => '18:00:00',
    'comment' => '電車遅延のため',
]);

$proposalBreak = ProposalBreak::create([
    'attendance_correct_request_id' => $application->id,
    'break_in' => '12:00:00',
    'break_out' => '13:00:00',
]);
