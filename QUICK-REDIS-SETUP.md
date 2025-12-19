# Cấu hình Redis nhanh

## Tìm 2 dòng này trong file redis.windows.conf:

### 1. Tìm dòng (khoảng dòng 672):
```conf
#maxmemory 500mb
```

**Sửa thành (bỏ dấu #):**
```conf
maxmemory 4gb
```

### 2. Tìm dòng (khoảng dòng 705):
```conf
# maxmemory-policy noeviction
```

**Sửa thành (bỏ dấu #):**
```conf
maxmemory-policy allkeys-lru
```

## Vị trí file config:
```
C:\Program Files\Redis\redis.windows.conf
```

## Sau khi sửa:
1. Lưu file (Ctrl+S)
2. Restart Redis service:
   - Mở PowerShell as Administrator
   - Chạy: `Restart-Service Redis`

## Hoặc dùng lệnh nhanh (không cần sửa file):
```bash
redis-cli CONFIG SET maxmemory 4gb
redis-cli CONFIG SET maxmemory-policy allkeys-lru
redis-cli CONFIG REWRITE
```

## Kiểm tra:
```bash
redis-cli CONFIG GET maxmemory
redis-cli CONFIG GET maxmemory-policy
```
