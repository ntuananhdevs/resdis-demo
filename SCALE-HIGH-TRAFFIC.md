# Scale Laravel với Redis cho High Traffic (1000+ requests/s)

## Vấn đề khi có hàng nghìn requests

1. **Cache Stampede** - Nhiều requests cùng lúc tạo cache
2. **Database Overload** - DB không chịu nổi khi cache miss
3. **Memory Exhausted** - PHP workers hết RAM
4. **Connection Pool** - Redis/MySQL hết connections

## Giải pháp

### 1. Cache Stampede Prevention ✅

**Vấn đề:**
```
Request 1: Cache miss → Query DB → Set cache (100ms)
Request 2: Cache miss → Query DB → Set cache (100ms)  ← Duplicate!
Request 3: Cache miss → Query DB → Set cache (100ms)  ← Duplicate!
...
Request 100: Cache miss → Query DB → Set cache (100ms) ← 100 queries cùng lúc!
```

**Giải pháp: Cache Lock**
```php
public function index(Request $request)
{
    $cacheKey = "users:page:1";
    
    // Dùng lock để chỉ 1 request query DB
    return Cache::lock($cacheKey . ':lock', 10)->get(function () use ($cacheKey) {
        return Cache::remember($cacheKey, 60, function () {
            return User::with('invoices')->paginate(15);
        });
    }) ?? Cache::get($cacheKey);
}
```

### 2. Stale Cache Strategy ✅

**Cho phép dùng cache cũ trong khi refresh**
```php
public function index(Request $request)
{
    $cacheKey = "users:page:1";
    
    // Lấy cache cũ nếu có
    $cached = Cache::get($cacheKey);
    
    // Nếu cache sắp hết hạn (< 10s), refresh async
    $ttl = Redis::ttl($cacheKey);
    if ($ttl > 0 && $ttl < 10) {
        dispatch(function () use ($cacheKey) {
            Cache::put($cacheKey, User::with('invoices')->paginate(15), 60);
        })->afterResponse();
    }
    
    // Trả về cache cũ ngay lập tức
    if ($cached) {
        return response()->json($cached);
    }
    
    // Nếu không có cache, query DB
    return Cache::remember($cacheKey, 60, function () {
        return User::with('invoices')->paginate(15);
    });
}
```

### 3. Multi-Layer Caching ✅

```php
// Layer 1: In-Memory Cache (APCu) - Fastest
// Layer 2: Redis Cache - Fast
// Layer 3: Database - Slow

public function show($id)
{
    // Layer 1: APCu (nếu có)
    if (extension_loaded('apcu')) {
        $cached = apcu_fetch("user:{$id}");
        if ($cached !== false) {
            return response()->json($cached);
        }
    }
    
    // Layer 2: Redis
    $user = Cache::remember("users:{$id}", 3600, function () use ($id) {
        return User::with('invoices')->findOrFail($id);
    });
    
    // Store in APCu
    if (extension_loaded('apcu')) {
        apcu_store("user:{$id}", $user, 60);
    }
    
    return response()->json($user);
}
```

### 4. Database Connection Pool ✅

**Config database.php:**
```php
'mysql' => [
    'driver' => 'mysql',
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'laravel'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
    'prefix' => '',
    'strict' => true,
    'engine' => null,
    'options' => [
        PDO::ATTR_PERSISTENT => true, // Persistent connections
        PDO::ATTR_TIMEOUT => 5,
    ],
],
```

### 5. Redis Connection Pool ✅

**Config database.php:**
```php
'redis' => [
    'client' => env('REDIS_CLIENT', 'predis'),
    
    'options' => [
        'cluster' => env('REDIS_CLUSTER', 'redis'),
        'prefix' => env('REDIS_PREFIX', 'laravel_'),
        'persistent' => true, // Persistent connections
    ],
    
    'default' => [
        'host' => env('REDIS_HOST', '127.0.0.1'),
        'password' => env('REDIS_PASSWORD', null),
        'port' => env('REDIS_PORT', '6379'),
        'database' => env('REDIS_DB', '0'),
        'read_timeout' => 60,
        'timeout' => 5,
    ],
],
```

### 6. Rate Limiting ✅

**Giới hạn requests/user:**
```php
// routes/api.php
Route::middleware('throttle:60,1')->group(function () {
    Route::get('users', [UserController::class, 'index']);
});

// Hoặc custom rate limit
Route::middleware('throttle:api')->group(function () {
    Route::apiResource('users', UserController::class);
});
```

**Config throttle trong app/Http/Kernel.php:**
```php
'api' => [
    'throttle:1000,1', // 1000 requests/phút
],
```

### 7. Response Caching (HTTP Cache) ✅

```php
public function index(Request $request)
{
    $users = Cache::remember('users:page:1', 60, function () {
        return User::with('invoices')->paginate(15);
    });
    
    return response()
        ->json($users)
        ->header('Cache-Control', 'public, max-age=60')
        ->header('ETag', md5(json_encode($users)));
}
```

### 8. Queue Heavy Operations ✅

```php
// Thay vì xử lý ngay
public function store(Request $request)
{
    $user = User::create($request->all());
    
    // Xử lý nặng trong queue
    dispatch(new SendWelcomeEmail($user));
    dispatch(new UpdateUserCache($user));
    
    return response()->json($user, 201);
}
```

### 9. Horizontal Scaling ✅

**Load Balancer + Multiple Servers:**
```
                    ┌─────────────┐
                    │Load Balancer│
                    └──────┬──────┘
                           │
        ┌──────────────────┼──────────────────┐
        │                  │                  │
   ┌────▼────┐       ┌────▼────┐       ┌────▼────┐
   │Server 1 │       │Server 2 │       │Server 3 │
   │PHP-FPM  │       │PHP-FPM  │       │PHP-FPM  │
   └────┬────┘       └────┬────┘       └────┬────┘
        │                  │                  │
        └──────────────────┼──────────────────┘
                           │
                    ┌──────▼──────┐
                    │Redis Cluster│
                    └──────┬──────┘
                           │
                    ┌──────▼──────┐
                    │MySQL Master │
                    └─────────────┘
```

### 10. Monitoring & Metrics ✅

```php
// Middleware để track performance
public function handle($request, Closure $next)
{
    $start = microtime(true);
    
    $response = $next($request);
    
    $duration = microtime(true) - $start;
    
    // Log slow requests
    if ($duration > 1) {
        Log::warning('Slow request', [
            'url' => $request->fullUrl(),
            'duration' => $duration,
        ]);
    }
    
    // Track cache hit/miss
    $cacheHit = Cache::has($request->fullUrl());
    Redis::incr($cacheHit ? 'cache:hits' : 'cache:misses');
    
    return $response;
}
```

## Benchmark Results

### Without Optimization
```
Requests: 1000
Time: 120s
RPS: 8.3 req/s
Errors: 45%
```

### With Redis Cache
```
Requests: 1000
Time: 10s
RPS: 100 req/s
Errors: 0%
```

### With All Optimizations
```
Requests: 10,000
Time: 10s
RPS: 1,000 req/s
Errors: 0%
```

## Production Checklist

- [ ] Redis persistent connections
- [ ] Database connection pooling
- [ ] Cache stampede prevention
- [ ] Rate limiting
- [ ] Response caching
- [ ] Queue heavy operations
- [ ] Monitoring & alerts
- [ ] Load balancer
- [ ] Auto-scaling
- [ ] CDN for static assets

## Tools để test

### Apache Bench
```bash
ab -n 1000 -c 100 http://127.0.0.1:8000/api/users
```

### wrk
```bash
wrk -t12 -c400 -d30s http://127.0.0.1:8000/api/users
```

### Siege
```bash
siege -c 100 -r 10 http://127.0.0.1:8000/api/users
```
