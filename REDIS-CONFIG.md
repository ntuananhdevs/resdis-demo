# Cấu hình tăng size Redis

## 1. Tìm file cấu hình Redis

### Windows (cài bằng MSI)
File config thường ở:
```
C:\Program Files\Redis\redis.windows.conf
```

Hoặc:
```
C:\Program Files\Redis\redis.windows-service.conf
```

## 2. Các cấu hình quan trọng

### Tăng max memory (Mặc định: không giới hạn)
```conf
# Giới hạn memory Redis sử dụng (ví dụ: 2GB)
maxmemory 2gb

# Hoặc
maxmemory 2147483648  # 2GB in bytes
maxmemory 4gb         # 4GB
maxmemory 8gb         # 8GB
```

### Chính sách xóa khi hết memory
```conf
# Xóa key có TTL gần hết hạn nhất (khuyến nghị cho cache)
maxmemory-policy allkeys-lru

# Các option khác:
# volatile-lru   - Xóa key có TTL, theo LRU
# allkeys-lru    - Xóa bất kỳ key nào, theo LRU (khuyến nghị)
# volatile-lfu   - Xóa key có TTL, theo LFU
# allkeys-lfu    - Xóa bất kỳ key nào, theo LFU
# volatile-random - Xóa key có TTL ngẫu nhiên
# allkeys-random  - Xóa key ngẫu nhiên
# volatile-ttl    - Xóa key có TTL sắp hết hạn
# noeviction      - Không xóa, trả lỗi khi hết memory
```

### Tối ưu hiệu suất
```conf
# Số lượng databases (mặc định: 16)
databases 16

# Timeout cho client không hoạt động (giây, 0 = không timeout)
timeout 0

# TCP keepalive
tcp-keepalive 300

# Số lượng samples cho LRU/LFU
maxmemory-samples 5
```

## 3. Cách áp dụng cấu hình

### Cách 1: Sửa file config và restart service

1. Mở file `redis.windows.conf` bằng Notepad (Run as Administrator)

2. Thêm/sửa các dòng:
```conf
maxmemory 4gb
maxmemory-policy allkeys-lru
```

3. Restart Redis service:
```powershell
# PowerShell (Run as Administrator)
Restart-Service Redis
```

### Cách 2: Cấu hình runtime (không cần restart)

```bash
# Kết nối Redis CLI
redis-cli

# Set max memory (4GB)
CONFIG SET maxmemory 4gb

# Set eviction policy
CONFIG SET maxmemory-policy allkeys-lru

# Lưu cấu hình vào file
CONFIG REWRITE

# Kiểm tra
CONFIG GET maxmemory
CONFIG GET maxmemory-policy
```

### Cách 3: Dùng PowerShell script

```powershell
# PowerShell (Run as Administrator)
redis-cli CONFIG SET maxmemory 4gb
redis-cli CONFIG SET maxmemory-policy allkeys-lru
redis-cli CONFIG REWRITE
```

## 4. Kiểm tra memory Redis

### Xem thông tin memory
```bash
redis-cli INFO memory
```

Output:
```
# Memory
used_memory:1234567
used_memory_human:1.18M
used_memory_rss:2345678
used_memory_peak:3456789
used_memory_peak_human:3.30M
maxmemory:4294967296
maxmemory_human:4.00G
maxmemory_policy:allkeys-lru
```

### Xem cấu hình hiện tại
```bash
redis-cli CONFIG GET maxmemory
redis-cli CONFIG GET maxmemory-policy
```

## 5. Script kiểm tra và cấu hình nhanh

### check-redis-config.bat
```batch
@echo off
echo ========================================
echo Redis Configuration Check
echo ========================================
echo.

echo Current maxmemory:
redis-cli CONFIG GET maxmemory

echo.
echo Current maxmemory-policy:
redis-cli CONFIG GET maxmemory-policy

echo.
echo Memory info:
redis-cli INFO memory | findstr "used_memory_human maxmemory_human"

pause
```

### set-redis-memory.bat
```batch
@echo off
echo ========================================
echo Set Redis Max Memory
echo ========================================
echo.

set /p memory="Nhap max memory (vd: 2gb, 4gb, 8gb): "

echo Setting maxmemory to %memory%...
redis-cli CONFIG SET maxmemory %memory%
redis-cli CONFIG SET maxmemory-policy allkeys-lru
redis-cli CONFIG REWRITE

echo.
echo Done! New configuration:
redis-cli CONFIG GET maxmemory
redis-cli CONFIG GET maxmemory-policy

pause
```

## 6. Khuyến nghị cho Laravel Cache

### Cho development (máy nhỏ)
```conf
maxmemory 512mb
maxmemory-policy allkeys-lru
```

### Cho production (máy trung bình)
```conf
maxmemory 2gb
maxmemory-policy allkeys-lru
```

### Cho production (máy lớn)
```conf
maxmemory 8gb
maxmemory-policy allkeys-lru
```

## 7. Monitoring Redis

### Xem real-time stats
```bash
redis-cli --stat
```

### Monitor tất cả commands
```bash
redis-cli MONITOR
```

### Xem slow queries
```bash
redis-cli SLOWLOG GET 10
```

## 8. Clear cache khi cần

```bash
# Xóa tất cả cache trong database hiện tại
redis-cli FLUSHDB

# Xóa tất cả cache trong tất cả databases
redis-cli FLUSHALL

# Xóa cache theo pattern
redis-cli --scan --pattern "users:*" | xargs redis-cli DEL
```
