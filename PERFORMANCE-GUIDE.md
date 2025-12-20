# Performance Guide: Query Hàng Nghìn Records ở Mức Microseconds

## 🚀 Các Endpoint Tối Ưu

### 0. **Show User** (Lấy 1 user theo ID)
```
GET /api/users/{id}
```

**Performance:**
- Cache MISS (lần đầu): ~5-10ms
- Redis HIT: ~50-100µs
- Static HIT: ~1-5µs ⚡

**Đặc điểm:**
- 3 tầng cache: Static → Redis → Database
- Eager loading invoices
- Cache 1 giờ (3600s)
- Tự động cache lock để tránh stampede

**Test:**
```bash
# Test với PHP script
php test-show-user.php 1

# Hoặc dùng batch file
test-show-user.bat

# Hoặc curl
curl http://localhost:8000/api/users/1
```

### 1. **Eloquent Optimized** (Khuyến nghị cho hầu hết trường hợp)
```
GET /api/users-all
```

**Performance:**
- Cache MISS (lần đầu): ~5-10ms
- Redis HIT: ~50-100µs
- Static HIT: ~1-5µs ⚡

**Đặc điểm:**
- Sử dụng Eloquent với select columns tối ưu
- 3 tầng cache: Static → Redis → Database
- Eager loading relationships
- Cache 5 phút

### 2. **Raw SQL** (Nhanh nhất khi cache MISS)
```
GET /api/users-all-raw
```

**Performance:**
- Cache MISS: ~2-5ms (nhanh hơn Eloquent 2-3x)
- Redis HIT: ~50-100µs
- Static HIT: ~1-5µs ⚡

**Đặc điểm:**
- Raw SQL với GROUP_CONCAT
- Nhanh hơn Eloquent khi query DB
- Tốt cho dataset lớn (>10k records)

### 3. **Streaming** (Cho dataset cực lớn >100k)
```
GET /api/users-all-stream
```

**Performance:**
- Streaming response (không chờ toàn bộ data)
- Memory efficient (chunk 50 records)
- Không cache (real-time data)

**Đặc điểm:**
- Phù hợp cho export data
- Không giới hạn memory
- Response ngay lập tức

## 📊 So Sánh Performance

| Method | Cache MISS | Redis HIT | Static HIT | Memory |
|--------|-----------|-----------|------------|--------|
| Show User | 5-10ms | 50-100µs | 1-5µs | Low |
| Eloquent Optimized | 5-10ms | 50-100µs | 1-5µs | Medium |
| Raw SQL | 2-5ms | 50-100µs | 1-5µs | Medium |
| Streaming | N/A | N/A | N/A | Low |
| Pagination | 3-8ms | 50-100µs | 1-5µs | Low |

## 🎯 Chiến Lược Cache 3 Tầng

### Tầng 1: Static Cache (Worker Memory)
- **Speed:** ~1-5µs
- **TTL:** 60-300 giây
- **Scope:** Per worker process
- **Best for:** Hot data, high traffic

### Tầng 2: Redis Cache
- **Speed:** ~50-100µs
- **TTL:** 300-3600 giây
- **Scope:** Shared across workers
- **Best for:** Warm data, medium traffic

### Tầng 3: Database
- **Speed:** 2-10ms
- **TTL:** N/A
- **Scope:** Persistent storage
- **Best for:** Cold data, cache MISS

## 🔧 Tối Ưu Hóa

### 1. Select Columns (Giảm 50-70% data transfer)
```php
User::select('id', 'name', 'email', 'created_at')
    ->with(['invoices' => function ($query) {
        $query->select('id', 'user_id', 'amount', 'status');
    }])
    ->get();
```

### 2. Indexes (Tăng tốc query 10-100x)
```sql
CREATE INDEX idx_users_email ON users(email);
CREATE INDEX idx_invoices_user_id ON invoices(user_id);
CREATE INDEX idx_invoices_status ON invoices(status);
```

### 3. Cache Lock (Tránh cache stampede)
```php
$lock = Cache::lock($cacheKey . ':lock', 10);
$lock->block(5, function () {
    // Query database
});
```

## 📈 Benchmark

### Test Show User API
```bash
# Test với user ID = 1
php test-show-user.php 1

# Hoặc dùng batch file
test-show-user.bat
```

### Test All Users API
```bash
php benchmark-users.php
```

### Load Test (Apache Bench)
```bash
load-test-all-users.bat
```

### Expected Results

**Show User (GET /api/users/1):**
```
First request:  ~5-10ms (cache MISS)
Second request: ~50-100µs (Redis HIT)
Third+ request: ~1-5µs (Static HIT)
Cache hit rate: >95%
```

**All Users (GET /api/users-all):**
```
First request:  ~5-10ms (cache MISS)
Subsequent:     ~50-100µs (Redis HIT)
Hot cache:      ~1-5µs (Static HIT)
Throughput:     5000-10000+ req/s
```

## 🎪 Test Scenarios

### Scenario 1: Test Single User
```bash
# Test user ID 1
curl http://localhost:8000/api/users/1

# Test user ID 100
curl http://localhost:8000/api/users/100

# Check cache headers
curl -I http://localhost:8000/api/users/1
```

### Scenario 2: Test All Users
```bash
# Eloquent optimized
curl http://localhost:8000/api/users-all

# Raw SQL (fastest)
curl http://localhost:8000/api/users-all-raw

# Streaming
curl http://localhost:8000/api/users-all-stream
```

### Scenario 3: High Concurrency
```bash
# 1000 requests to show user
ab -n 1000 -c 10 http://localhost:8000/api/users/1

# 1000 requests to all users
ab -n 1000 -c 10 http://localhost:8000/api/users-all
```

## 🔍 Monitoring

### Check Cache Headers
```bash
curl -I http://localhost:8000/api/users/1
```

Response headers:
```
X-Cache: STATIC-HIT | REDIS-HIT | MISS
X-Cache-Age: 45 (seconds)
X-Response-Time: ~1µs | ~50µs | ~5ms
```

### Cache Status
- **STATIC-HIT:** Ultra-fast (~1-5µs)
- **REDIS-HIT:** Fast (~50-100µs)
- **MISS:** Slow (~2-10ms)

## 💡 Best Practices

1. **Sử dụng show endpoint** cho single user queries
2. **Sử dụng Eloquent Optimized** cho hầu hết trường hợp
3. **Sử dụng Raw SQL** khi cần performance tối đa
4. **Sử dụng Streaming** cho dataset >100k records
5. **Monitor cache hit rate** (target: >95%)
6. **Adjust cache TTL** dựa trên data freshness requirements
7. **Use indexes** cho tất cả foreign keys và search columns
8. **Select only needed columns** để giảm data transfer
9. **Use cache locks** để tránh cache stampede

## 🚨 Troubleshooting

### Performance chậm?
1. Check Redis connection: `redis-cli ping`
2. Check indexes: `SHOW INDEX FROM users`
3. Check cache hit rate: Monitor `X-Cache` header
4. Clear cache: Restart FrankenPHP worker

### Memory issues?
1. Sử dụng Streaming endpoint
2. Giảm cache TTL
3. Tăng chunk size trong streaming

### Cache không work?
1. Check Redis config: `config/cache.php`
2. Check `.env`: `CACHE_DRIVER=redis`
3. Restart Redis: `redis-server`
4. Clear cache: `php artisan cache:clear`

## 📚 API Endpoints Summary

```
# CRUD Operations
GET    /api/users           - List users (paginated)
GET    /api/users/{id}      - Show single user (microseconds)
POST   /api/users           - Create user
PUT    /api/users/{id}      - Update user
DELETE /api/users/{id}      - Delete user

# Optimized Queries
GET    /api/users-all       - All users (Eloquent optimized)
GET    /api/users-all-raw   - All users (Raw SQL, fastest)
GET    /api/users-all-stream - All users (Streaming)
GET    /api/users-count     - Count users
```

## 📚 Resources

- [Laravel Query Optimization](https://laravel.com/docs/queries)
- [Redis Caching](https://redis.io/docs/manual/client-side-caching/)
- [FrankenPHP Worker Mode](https://frankenphp.dev/docs/worker/)
- [Database Indexing](https://dev.mysql.com/doc/refman/8.0/en/optimization-indexes.html)
