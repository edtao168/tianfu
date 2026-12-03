<?php
// app/Traits/HasShop.php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait HasShop
{
	protected static function bootHasShop(): void
	{
		// 1. 自動寫入：建立資料時，若未傳入 shop_id，代入當前帳本
		static::creating(function ($model) {
			if (empty($model->shop_id)) {
				$model->shop_id = self::resolveCurrentShopId();
			}
		});

		// 2. 自動隔離：查詢時，套用當前帳本
		static::addGlobalScope('shop_isolation', function (Builder $builder) {
			$builder->where('shop_id', self::resolveCurrentShopId());
		});
	}

	/**
	 * 解析當前帳本 ID。
	 *
	 * - HTTP 請求：讀 session('current_shop_id')，fallback 1
	 * - CLI（tinker/queue/command）：session 可能不存在，fallback 1
	 */
	private static function resolveCurrentShopId(): int
	{
		if (!request()->hasSession()) {
			return 1;
		}

		return (int) (session('current_shop_id') ?? 1);
	}
}