<?php // app/Http/Middleware/EnsureUserBelongsToShop.php
namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserBelongsToShop
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return $next($request);  // 未登入，由 auth middleware 處理
        }

        $shopId = session('current_shop_id');

        if (!$shopId) {
            // 無 current_shop_id，fallback 到第一個 shop
            $fallback = Auth::user()->shops()->value('shops.id');
            if ($fallback) {
                session(['current_shop_id' => $fallback]);
            }
            return $next($request);
        }

        // 檢查成員資格
        $belongs = Auth::user()->shops()->where('shops.id', $shopId)->exists();

        if (!$belongs) {
            // 不屬於該 shop，fallback 到第一個 shop
            $fallback = Auth::user()->shops()->value('shops.id');
            if ($fallback) {
                session(['current_shop_id' => $fallback]);
            } else {
                abort(403, '您不屬於任何帳本');
            }
        }

        return $next($request);
    }
}