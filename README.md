# coachtech_勤怠管理アプリ

## 環境構築

#### 1. リポジトリのクローンとプロジェクトファイルへの移動

```bash
git clone git@github.com:kazu-hisami2/attendance-app.git
cd attendance-app
```

#### 2. .envの作成と編集

`cp .env.example .env`で.envファイルを作成した後、データベース接続情報が以下と一致するよう設定してください。

```env
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=sail
DB_PASSWORD=password

MAIL_MAILER=smtp
MAIL_HOST=mailpit
MAIL_PORT=1025
```

#### 3. コンテナ起動・初期セットアップ

```bash
./vendor/bin/sail up -d
./vendor/bin/sail composer install
./vendor/bin/sail artisan key:generate
./vendor/bin/sail artisan migrate --seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run build
```

※ 開発時にファイル変更をリアルタイム反映したい場合は npm run build の代わりに `./vendor/bin/sail npm run dev` を使用してください。

※ 必要に応じてエイリアスを設定すると便利です（例：`alias sail='[ -f sail ] && bash sail || bash vendor/bin/sail'`）。

## 使用技術（実行環境）
- PHP 8.5
- Laravel 10.x
- MySQL 8.4

## ER図

```mermaid
erDiagram
    direction LR
    users ||--o{ attendance_records : "has many"
    users ||--o{ applications : "has many"
    attendance_records ||--o{ attendance_breaks : "has many"
    attendance_records ||--o{ applications : "has many"
    applications ||--o{ proposal_breaks : "has many"

    users {
        bigint_unsigned id PK
        varchar_255 name
        varchar_255 email UK
        timestamp email_verified_at
        varchar_255 password
        varchar_100 remember_token
        boolean admin_status
        timestamp created_at
        timestamp updated_at
    }

    attendance_records {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        date date
        time clock_in
        time clock_out
        varchar_255 comment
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

    applications {
        bigint_unsigned id PK
        bigint_unsigned user_id FK
        bigint_unsigned attendance_record_id FK
        tinyint_unsigned status
        date new_date
        time new_clock_in
        time new_clock_out
        varchar_255 comment
        timestamp created_at
        timestamp updated_at
    }

    proposal_breaks {
        bigint_unsigned id PK
        bigint_unsigned application_id FK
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

## シーダーで作成されるユーザーのログイン情報

| 名前 | メールアドレス | パスワード |
| :- | :- | :- |
| ユーザー1（一般ユーザー） | `user1@example.com` | password |
| ユーザー2（一般ユーザー） | `user2@example.com` | password |
| ユーザー3（管理者） | `user3@example.com` | password |