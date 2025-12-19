# Hướng dẫn Seed Users

## Test trước (10,000 users - ~5-10 giây)
```bash
php seed-users-fast.php
```

## Seed 100,000 users (~1-2 phút)
```bash
php seed-users-fast.php 100000
```

## Seed 1,000,000 users (~10-20 phút)
```bash
php seed-users-fast.php 1000000
```

hoặc

```bash
php seed-million-users.php
```

## Lưu ý quan trọng

### 1. Tối ưu MySQL cho bulk insert
Thêm vào file `my.ini` hoặc `my.cnf`:
```ini
[mysqld]
innodb_buffer_pool_size = 1G
innodb_log_file_size = 256M
innodb_flush_log_at_trx_commit = 2
max_allowed_packet = 64M
```

### 2. Tăng memory limit PHP
Trong file `php.ini`:
```ini
memory_limit = 512M
max_execution_time = 0
```

### 3. Kiểm tra số lượng users
```bash
php artisan tinker --execute="echo User::count();"
```

### 4. Xóa tất cả users
```bash
php artisan tinker --execute="User::truncate();"
```

## Thông tin đăng nhập
- Email: `user1@example.com` đến `user1000000@example.com`
- Password: `password` (cho tất cả users)

## Test API với 1 triệu users
```bash
# Lấy user đầu tiên
curl http://127.0.0.1:8000/api/users/1

# Lấy user cuối cùng
curl http://127.0.0.1:8000/api/users/1000000

# Lấy danh sách (sẽ rất chậm nếu không có cache!)
curl http://127.0.0.1:8000/api/users
```

## So sánh tốc độ với/không có Redis Cache

### Không có cache (chậm)
```bash
# Xóa cache
php artisan cache:clear

# Test API
curl http://127.0.0.1:8000/api/users
# Thời gian: ~2-5 giây
```

### Có cache (nhanh)
```bash
# Lần 1: Lấy từ DB và cache
curl http://127.0.0.1:8000/api/users
# Thời gian: ~2-5 giây

# Lần 2: Lấy từ Redis cache
curl http://127.0.0.1:8000/api/users
# Thời gian: ~50-200ms (nhanh hơn 10-100 lần!)
```
