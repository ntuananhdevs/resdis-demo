# PHP Scale Solutions cho Big Data

## Vấn đề
Load 10,000 users + 100,000 invoices vào memory → PHP hết RAM (512MB)

## Giải pháp

### 1. Tăng PHP Memory Limit ✅

#### Cách 1: Trong code (runtime)
```php
ini_set('memory_limit', '2G');
```

#### Cách 2: File .htaccess (Apache)
```apache
php_value memory_limit 2G
php_value max_execution_time 300
```

#### Cách 3: php.ini (Global)
```ini
memory_limit = 2G
max_execution_time = 300
```

### 2. Pagination (Best Practice) ✅

```php
// Thay vì load tất cả
$users = User::with('invoices')->get(); // ❌ Hết memory

// Dùng pagination
$users = User::with('invoices')->paginate(15); // ✅ Chỉ load 15 users
```

**API:**
```
GET /api/users?page=1&per_page=15
GET /api/users?page=2&per_page=15
```

### 3. Chunking - Load từng batch ✅

```php
// Load 100 users mỗi lần, xử lý xong giải phóng memory
User::with('invoices')->chunk(100, function ($users) {
    foreach ($users as $user) {
        // Process user
    }
    // Memory được giải phóng sau mỗi chunk
});
```

### 4. Lazy Loading / Cursor ✅

```php
// Dùng cursor thay vì get() - tiết kiệm memory
foreach (User::with('invoices')->cursor() as $user) {
    // Chỉ load 1 user vào memory tại 1 thời điểm
}
```

### 5. Streaming Response ✅

```php
// Gửi data từng phần, không cần load hết vào memory
return response()->stream(function () {
    echo '{"data":[';
    
    $first = true;
    User::chunk(100, function ($users) use (&$first) {
        foreach ($users as $user) {
            if (!$first) echo ',';
            echo json_encode($user);
            $first = false;
            flush(); // Gửi ngay
        }
    });
    
    echo ']}';
});
```

### 6. Select Only Needed Columns ✅

```php
// Thay vì load tất cả columns
$users = User::with('invoices')->get(); // ❌ Load hết

// Chỉ load columns cần thiết
$users = User::select('id', 'name', 'email')
    ->with('invoices:id,user_id,amount,status')
    ->get(); // ✅ Nhẹ hơn nhiều
```

### 7. Cache Smartly ✅

```php
// Cache từng trang, không cache tất cả
Cache::remember("users:page:{$page}", 60, function () use ($page) {
    return User::with('invoices')->paginate(15);
});
```

### 8. Database Indexing ✅

```php
// Thêm index để query nhanh hơn
Schema::table('invoices', function (Blueprint $table) {
    $table->index('user_id');
    $table->index('status');
});
```

### 9. Eager Loading Optimization ✅

```php
// Thay vì N+1 queries
$users = User::all();
foreach ($users as $user) {
    $user->invoices; // ❌ N+1 problem
}

// Dùng eager loading
$users = User::with('invoices')->get(); // ✅ Chỉ 2 queries
```

### 10. Queue cho Heavy Tasks ✅

```php
// Xử lý nặng trong queue, không block request
dispatch(new ProcessLargeDataset($userId));
```

## APIs đã tạo

### 1. Pagination (Recommended)
```bash
GET /api/users?page=1&per_page=15
```
- Load 15 users/page
- Cache mỗi page riêng
- Memory: ~10MB/request

### 2. Streaming All Users
```bash
GET /api/users-all
```
- Stream tất cả users
- Không giới hạn memory
- Dùng chunking

### 3. Count Users
```bash
GET /api/users-count
```
- Đếm nhanh
- Cache 5 phút

### 4. Single User
```bash
GET /api/users/1
```
- Load 1 user + invoices
- Cache 1 giờ

## So sánh Performance

| Method | Memory | Speed | Use Case |
|--------|--------|-------|----------|
| `get()` | 500MB+ | Fast | < 1000 records |
| `paginate()` | 10MB | Fast | UI pagination |
| `chunk()` | 20MB | Medium | Background jobs |
| `cursor()` | 5MB | Slow | Very large dataset |
| `stream()` | 10MB | Medium | API streaming |

## Khuyến nghị cho project

### Development (1,000 users)
```php
// Có thể dùng get()
$users = User::with('invoices')->get();
```

### Production (10,000+ users)
```php
// Bắt buộc dùng pagination
$users = User::with('invoices')->paginate(15);
```

### Big Data (100,000+ users)
```php
// Dùng chunking hoặc cursor
User::chunk(100, function ($users) {
    // Process
});
```

## Test Performance

```bash
# Test pagination
curl http://127.0.0.1:8000/api/users?page=1

# Test streaming
curl http://127.0.0.1:8000/api/users-all

# Test count
curl http://127.0.0.1:8000/api/users-count
```
