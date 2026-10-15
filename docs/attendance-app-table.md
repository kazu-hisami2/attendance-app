## テーブル定義書

#### usersテーブル
| カラム名 | データ型 | 制約 | 説明 |
| :-: | :-: | :-: | :-: |
| id | BIGINT | PRIMARY KEY, AUTO_INCREMENT | ユーザーを区別するための番号 |
| name | VARCHAR(255) | NOT NULL | ユーザーの名前 |
| email | VARCHAR(255) | NOT NULL, UNIQUE | ユーザーのメールアドレス |
| email_verified_at | TIMESTAMP | - | メールアドレスが登録された日時 |
| password | VARCHAR(255) | NOT NULL | ユーザーのパスワード |
| remember_token | VARCHAR(100) | - | ログイン状態保持用のトークン |
| admin_status | BOOLEAN | NOT NULL | 管理者かどうか（デフォルト値はfalse） |
| created_at | TIMESTAMP | - | ユーザー情報が登録された日時 |
| updated_at | TIMESTAMP | - | ユーザー情報が編集された日時 |

#### attendance_recordsテーブル
| カラム名 | データ型 | 制約 | 説明 |
| :-: | :-: | :-: | :-: |
| id | BIGINT | PRIMARY KEY, AUTO_INCREMENT | 勤怠記録を区別するための番号 |
| user_id | BIGINT | NOT NULL, Foreign KEY | 勤怠を記録するユーザー |
| date | DATE | NOT NULL | 出勤日 |
| clock_in | TIME | NOT NULL | 出勤時刻 |
| clock_out | TIME | - | 退勤時刻（clock_in より後） |
| comment | TEXT | - | 備考 |
| created_at | TIMESTAMP | - | 勤怠記録が登録された日時 |
| updated_at | TIMESTAMP | - | 勤怠記録が編集された日時 |

#### breaksテーブル
| カラム名 | データ型 | 制約 | 説明 |
| :-: | :-: | :-: | :-: |
| id | BIGINT | PRIMARY KEY, AUTO_INCREMENT | 休憩記録を区別するための番号 |
| attendance_record_id | BIGINT | NOT NULL, Foreign KEY | 休憩が属する勤怠記録 |
| break_in | TIME | NOT NULL | 休憩開始時刻 |
| break_out | TIME | - | 休憩終了時刻 |
| created_at | TIMESTAMP | - | 休憩記録が登録された日時 |
| updated_at | TIMESTAMP | - | 休憩記録が編集された日時 |

#### attendance_correct_requestsテーブル
| カラム名 | データ型 | 制約 | 説明 |
| :-: | :-: | :-: | :-: |
| id | BIGINT | PRIMARY KEY, AUTO_INCREMENT | 申請を区別するための番号 |
| user_id | BIGINT | NOT NULL, Foreign KEY | 勤怠を申請するユーザー |
| attendance_record_id | BIGINT | NOT NULL, Foreign KEY | 申請する勤怠記録 |
| status | TINYINT | NOT NULL | 申請状況（1:承認待ち，2:承認済み） |
| date | DATE | NOT NULL | 申請する勤怠の日にち |
| new_clock_in | TIME | NOT NULL | 出勤時刻の申請 |
| new_clock_out | TIME | NOT NULL | 退勤時刻の申請 |
| comment | TEXT | NOT NULL | 備考（申請の理由） |
| created_at | TIMESTAMP | - | 勤怠申請が送られた日時 |
| updated_at | TIMESTAMP | - | 勤怠申請が更新された日時 |

#### proposal_breaksテーブル
| カラム名 | データ型 | 制約 | 説明 |
| :-: | :-: | :-: | :-: |
| id | BIGINT | PRIMARY KEY, AUTO_INCREMENT | 申請の休憩記録を区別するための番号 |
| attendance_correct_id | BIGINT | NOT NULL, Foreign KEY | 休憩記録が属する勤怠申請 |
| break_in | TIME | NOT NULL | 休憩開始時刻 |
| break_out | TIME | NOT NULL | 休憩終了時刻 |
| created_at | TIMESTAMP | - | 休憩申請が登録された日時 |
| updated_at | TIMESTAMP | - | 休憩申請が編集された日時 |
