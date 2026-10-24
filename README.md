# coachtech_勤怠管理アプリ

## 環境構築

#### Docerビルド
1. 

2. 
#### Laravel環境構築
1. 

2. 

3. 

4. 

5. 

6. 

## 使用技術（実行環境）
- PHP 8.1
- Laravel 10.10
- MySQL 8.4

## ER図

```mermaid
erDiagram
    direction LR
    users ||--o{ attendance_records : "has many"
    users ||--o{ attendance_correct_requests : "has many"
    attendance_records ||--o{ attendance_breaks : "has many"
    attendance_records ||--o| attendance_correct_requests : "belongs to"
    attendance_correct_requests ||--o{ proposal_breaks : "has many"

    users {
        bigint_unsigned id PK
        varchar_255 name
        varchar_255 email UK
        timestamp email_verified_at
        varchar_255 password
        varchar_100 remember_token
        boolean is_admin
        timestamp created_at
        timestamp updated_at
    }

    attendance_records {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        date date
        time clock_in
        time clock_out
        text comment
        time total_time
        time total_break_time
        timestamp created_at
        timestamp updated_at
    }

    attendance_breaks {
        bigint_unsigned id PK
        bigint_unsigned attendance_record_id FK
        time break_in
        time break_out
        timestamp created_at
        timestamp updated_at
    }

    attendance_correct_requests {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        bigint_unsigned attendance_record_id FK
        tinyint_unsigned status
        date date
        time new_clock_in
        time new_clock_out
        text comment
        timestamp created_at
        timestamp updated_at
    }

    proposal_breaks {
        bigint_unsigned id PK
        bigint_unsigned attendance_correnct_request_id FK
        time break_in
        time break_out
        timestamp created_at
        timestamp updated_at
    }
```

## URL
- 開発環境： http://localhost/ 
- phpMyAdmin： http://localhost8080/
- Mailpit： http://localhost8025/