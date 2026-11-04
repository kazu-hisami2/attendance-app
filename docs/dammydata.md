// tinkerでのデータ投入とアクセサ確認用

use App\Models\User;
use App\Models\AttendanceRecord;
use App\Models\AttendanceBreak;
use App\Models\Application;
use App\Models\ProposalBreak;

$user = User::create([
    'name'=>'staff1',
    'email'=>'staff1@example.com',
    'password'=>bcrypt('password'),
]);

$attendance = AttendanceRecord::create([
    'user_id' => $user->id,
    'date' => '26-10-28',
    'clock_in' => '09:00:00',
    'clock_out' => '18:00:00',
    'total_break_time' => '01:00:00',
    'total_time' => '08:00:00',
]);

$attendanceBreak = AttendanceBreak::create([
    'user_id' => $attendance->user_id,
    'attendance_record_id' => $attendance->id,
    'break_in' => '12:00:00',
    'break_out' => '13:00:00',
]);

$user = User::create([
    'name'=>'staff2',
    'email'=>'staff2@example.com',
    'password'=>bcrypt('password'),
]);

$attendance = AttendanceRecord::create([
    'user_id' => $user->id,
    'date' => '26-10-30',
    'clock_in' => '09:30:00',
    'clock_out' => '18:30:00',
    'total_break_time' => '01:00:00',
    'total_time' => '08:00:00',
]);

$attendanceBreak = AttendanceBreak::create([
    'user_id' => $attendance->user_id,
    'attendance_record_id' => $attendance->id,
    'break_in' => '12:00:00',
    'break_out' => '13:00:00',
]);

User::forceCreate([
    'name'=>'admin',
    'email'=>'admin@example.com',
    'password'=>bcrypt('password'),
    'admin_status' => true,
]);