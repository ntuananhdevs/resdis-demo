# Laravel Redis Cache - Syntax đầy đủ

## 1. LƯU CACHE (Store/Put)

### Cache::put() - Lưu cache với thời gian
```php
use Illuminate\Support\Facades\Cache;

// Lưu trong X giây
Cache::put('key', 'value', 60); // 60 giây
Cache::put('key', 'value', now()->addMinutes(10)); // 10 phút
Cache::put('key', 'value', now()->addHours(1)); // 1 giờ

// Lưu mãi mãi (không hết hạn)
Cache::put('key', 'value');
Cache::forever('key', 'value');

// Lưu array/object
Cache::put('users', ['name' => 'John'], 60);
Cache::put('user:1', $user, 3600);
```

### Cache::add() - Chỉ lưu nếu chưa tồn tại
```php
// Trả về true nếu lưu thành công, false nếu key đã tồn tại
if (Cache::add('key', 'value', 60)) {
    echo "Đã lưu cache mới";
}
```

## 2. LẤY CACHE (Retrieve)

### Cache::get() - Lấy giá trị
```php
// Lấy cache
$value = Cache::get('key');

// Lấy với giá trị mặc định nếu không tồn tại
$value = Cache::get('key', 'default value');
$value = Cache::get('key', function() {
    return 'default value';
});
```

### Cache::has() - Kiểm tra tồn tại
```php
if (Cache::has('key')) {
    echo "Cache tồn tại";
}
```

### Cache::missing() - Kiểm tra không tồn tại
```php
if (Cache::missing('key')) {
    echo "Cache không tồn tại";
}
```

### Cache::pull() - Lấy và xóa
```php
// Lấy giá trị và xóa cache luôn
$value = Cache::pull('key');
```

## 3. CACHE THÔNG MINH (Remember)

### Cache::remember() - Tự động cache nếu chưa có
```php
// Nếu cache tồn tại: lấy từ cache
// Nếu chưa có: chạy closure, lưu vào cache, rồi trả về
$users = Cache::remember('users:all', 60, function () {
    return User::all();
});

// Với thời gian động
$users = Cache::remember('users:all', now()->addHour(), function () {
    return User::all();
});
```

### Cache::rememberForever() - Cache mãi mãi
```php
$settings = Cache::rememberForever('settings', function () {
    return DB::table('settings')->get();
});
```

### Cache::sear() - Alias của rememberForever
```php
$config = Cache::sear('config', function () {
    return Config::all();
});
```

## 4. XÓA CACHE (Delete)

### Cache::forget() - Xóa một key
```php
Cache::forget('key');

// Xóa nhiều keys
Cache::forget('users:all');
Cache::forget('users:1');
```

### Cache::flush() - Xóa tất cả cache
```php
Cache::flush(); // Xóa toàn bộ cache
```

### Cache::delete() - Alias của forget
```php
Cache::delete('key');
```

## 5. TĂNG/GIẢM GIÁ TRỊ (Increment/Decrement)

```php
// Tăng giá trị
Cache::increment('counter'); // Tăng 1
Cache::increment('counter', 5); // Tăng 5

// Giảm giá trị
Cache::decrement('counter'); // Giảm 1
Cache::decrement('counter', 3); // Giảm 3
```

## 6. SỬ DỤNG REDIS TRỰC TIẾP

### Redis::set() / Redis::get()
```php
use Illuminate\Support\Facades\Redis;

// Lưu (không hết hạn)
Redis::set('key', 'value');

// Lưu với thời gian (giây)
Redis::setex('key', 60, 'value');

// Lấy giá trị
$value = Redis::get('key');

// Xóa
Redis::del('key');
Redis::del(['key1', 'key2', 'key3']);
```

### Redis Commands khác
```php
// Kiểm tra tồn tại
Redis::exists('key'); // 1 = có, 0 = không

// Lấy tất cả keys
$keys = Redis::keys('*');
$keys = Redis::keys('users:*'); // Pattern matching

// TTL (thời gian còn lại)
$ttl = Redis::ttl('key'); // Trả về số giây

// Set TTL cho key đã tồn tại
Redis::expire('key', 60);

// Lấy nhiều keys cùng lúc
$values = Redis::mget(['key1', 'key2', 'key3']);

// Set nhiều keys cùng lúc
Redis::mset(['key1' => 'value1', 'key2' => 'value2']);

// Ping
Redis::ping(); // Trả về "PONG"
```

## 7. CACHE TAGS (Nhóm cache)

```php
// Lưu cache với tags
Cache::tags(['users', 'admins'])->put('user:1', $user, 60);

// Lấy cache theo tags
$user = Cache::tags(['users'])->get('user:1');

// Xóa tất cả cache của một tag
Cache::tags(['users'])->flush();

// Xóa nhiều tags
Cache::tags(['users', 'admins'])->flush();
```

## 8. CACHE LOCK (Atomic Locks)

```php
// Tạo lock
$lock = Cache::lock('process-orders', 10); // 10 giây

if ($lock->get()) {
    // Xử lý công việc
    processOrders();
    
    $lock->release();
}

// Lock với callback
Cache::lock('process-orders')->get(function () {
    processOrders();
});

// Block và chờ lock
$lock = Cache::lock('process-orders', 10);
$lock->block(5); // Chờ tối đa 5 giây
```

## 9. VÍ DỤ THỰC TÊ

### Ví dụ 1: Cache danh sách users
```php
public function index()
{
    $users = Cache::remember('users:all', 300, function () {
        return User::with('posts')->get();
    });
    
    return response()->json($users);
}
```

### Ví dụ 2: Cache một user
```php
public function show($id)
{
    $user = Cache::remember("users:{$id}", 3600, function () use ($id) {
        return User::findOrFail($id);
    });
    
    return response()->json($user);
}
```

### Ví dụ 3: Xóa cache khi update
```php
public function update(Request $request, $id)
{
    $user = User::findOrFail($id);
    $user->update($request->all());
    
    // Xóa cache
    Cache::forget("users:{$id}");
    Cache::forget('users:all');
    
    return response()->json($user);
}
```

### Ví dụ 4: Cache với điều kiện
```php
public function getUsers($active = true)
{
    $cacheKey = $active ? 'users:active' : 'users:inactive';
    
    return Cache::remember($cacheKey, 600, function () use ($active) {
        return User::where('active', $active)->get();
    });
}
```

### Ví dụ 5: Cache counter
```php
public function incrementViews($postId)
{
    $views = Cache::increment("post:{$postId}:views");
    
    // Lưu vào DB mỗi 100 views
    if ($views % 100 === 0) {
        Post::find($postId)->update(['views' => $views]);
    }
    
    return $views;
}
```

### Ví dụ 6: Cache với fallback
```php
public function getSettings()
{
    return Cache::remember('settings', 3600, function () {
        return [
            'site_name' => config('app.name'),
            'maintenance' => false,
            'features' => Feature::all()
        ];
    });
}
```

## 10. HELPER FUNCTIONS

```php
// Lưu cache
cache(['key' => 'value'], 60);

// Lấy cache
$value = cache('key');

// Lấy với default
$value = cache('key', 'default');

// Cache forever
cache()->forever('key', 'value');

// Xóa
cache()->forget('key');
```

## 11. THỜI GIAN CACHE

```php
// Giây
Cache::put('key', 'value', 60); // 60 giây

// Phút
Cache::put('key', 'value', now()->addMinutes(10));

// Giờ
Cache::put('key', 'value', now()->addHours(1));

// Ngày
Cache::put('key', 'value', now()->addDays(7));

// Tuần
Cache::put('key', 'value', now()->addWeeks(2));

// Tháng
Cache::put('key', 'value', now()->addMonths(1));

// Năm
Cache::put('key', 'value', now()->addYears(1));

// Mãi mãi
Cache::forever('key', 'value');
```

## 12. CACHE EVENTS

```php
// Lắng nghe khi cache hit
Cache::listen(function ($event) {
    if ($event instanceof \Illuminate\Cache\Events\CacheHit) {
        Log::info('Cache hit: ' . $event->key);
    }
});

// Lắng nghe khi cache miss
Cache::listen(function ($event) {
    if ($event instanceof \Illuminate\Cache\Events\CacheMissed) {
        Log::info('Cache missed: ' . $event->key);
    }
});
```

## 13. BEST PRACTICES

```php
// ✅ TỐT: Sử dụng namespace cho keys
Cache::put('users:list:active', $users, 300);
Cache::put('posts:123:comments', $comments, 600);

// ❌ KHÔNG TỐT: Keys không rõ ràng
Cache::put('data', $users, 300);

// ✅ TỐT: Xóa cache khi dữ liệu thay đổi
public function update($id)
{
    $user = User::find($id);
    $user->update($data);
    
    Cache::forget("users:{$id}");
    Cache::forget('users:all');
}

// ✅ TỐT: Sử dụng remember cho đơn giản
$users = Cache::remember('users:all', 300, fn() => User::all());

// ❌ KHÔNG TỐT: Kiểm tra và lưu thủ công
if (!Cache::has('users:all')) {
    Cache::put('users:all', User::all(), 300);
}
$users = Cache::get('users:all');
```
