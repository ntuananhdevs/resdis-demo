<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 15);
        $page = $request->get('page', 1);
        $cacheKey = "users:page:{$page}:per_page:{$perPage}";

        // CACHE STAMPEDE PREVENTION
        // Dùng lock để chỉ 1 request query DB khi cache miss
        $lock = Cache::lock($cacheKey . ':lock', 10);

        try {
            // Thử lấy cache trước
            $cached = Cache::get($cacheKey);
            if ($cached) {
                return response()->json($cached)
                    ->header('X-Cache', 'HIT')
                    ->header('Cache-Control', 'public, max-age=60');
            }

            // Nếu không có cache, acquire lock
            if ($lock->get()) {
                $users = User::with('invoices')->paginate($perPage);
                Cache::put($cacheKey, $users, 60);

                return response()->json($users)
                    ->header('X-Cache', 'MISS')
                    ->header('Cache-Control', 'public, max-age=60');
            }

            // Nếu không get được lock, đợi và lấy cache
            sleep(1);
            $users = Cache::get($cacheKey) ?? User::with('invoices')->paginate($perPage);

            return response()->json($users)
                ->header('X-Cache', 'WAIT')
                ->header('Cache-Control', 'public, max-age=60');
        } finally {
            $lock->release();
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
        ]);

        // Xóa cache danh sách users
        Cache::forget('users:all:with-invoices');

        // Load invoices và cache
        $user->load('invoices');
        Cache::put("users:{$user->id}:with-invoices", $user, 3600);

        return response()->json($user, 201);
    }

    public function show($id)
    {
        $cacheKey = "users:{$id}:with-invoices";

        // Cache với lock để tránh stampede
        $lock = Cache::lock($cacheKey . ':lock', 10);

        try {
            $cached = Cache::get($cacheKey);
            if ($cached) {
                return response()->json($cached)
                    ->header('X-Cache', 'HIT')
                    ->header('Cache-Control', 'public, max-age=3600');
            }

            if ($lock->get()) {
                $user = User::with('invoices')->findOrFail($id);
                Cache::put($cacheKey, $user, 3600);

                return response()->json($user)
                    ->header('X-Cache', 'MISS')
                    ->header('Cache-Control', 'public, max-age=3600');
            }

            sleep(1);
            $user = Cache::get($cacheKey) ?? User::with('invoices')->findOrFail($id);

            return response()->json($user)
                ->header('X-Cache', 'WAIT')
                ->header('Cache-Control', 'public, max-age=3600');
        } finally {
            $lock->release();
        }
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => ['sometimes', 'email', Rule::unique('users')->ignore($user->id)],
            'password' => 'sometimes|string|min:6',
        ]);

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $user->update($validated);

        // Xóa cache của user này và danh sách users
        Cache::forget("users:{$id}:with-invoices");
        Cache::forget('users:all:with-invoices');

        // Load invoices và cache lại
        $user->load('invoices');
        Cache::put("users:{$user->id}:with-invoices", $user, 3600);

        return response()->json($user);
    }

    public function destroy($id)
    {
        $user = User::findOrFail($id);
        $user->delete();

        // Xóa cache của user này và danh sách users
        Cache::forget("users:{$id}:with-invoices");
        Cache::forget('users:all:with-invoices');

        return response()->json(['message' => 'User deleted successfully']);
    }

    // Lấy tất cả users với streaming (không giới hạn memory)
    public function indexAll()
    {
        ini_set('memory_limit', '2G');

        return response()->stream(function () {
            echo '{"data":[';

            $first = true;
            User::with('invoices')->chunk(100, function ($users) use (&$first) {
                foreach ($users as $user) {
                    if (!$first) echo ',';
                    echo json_encode($user);
                    $first = false;
                    flush(); // Gửi data ngay lập tức
                }
            });

            echo '],"total":' . User::count() . '}';
        }, 200, [
            'Content-Type' => 'application/json',
            'X-Accel-Buffering' => 'no', // Disable nginx buffering
        ]);
    }

    // Đếm users nhanh
    public function count()
    {
        $count = Cache::remember('users:count', 300, function () {
            return User::count();
        });

        return response()->json(['count' => $count]);
    }
}
