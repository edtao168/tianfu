<?php
// app/Models/Shop.php
// 帳本（shop_id=ledger_id）是隔離邊界，user_id 只是「這筆資料是誰建的」的記錄，不是查詢隔離條件。

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    protected $fillable = [
        'name',
        'description',
        'owner_id',
    ];

    protected $casts = [
        'owner_id' => 'integer',
    ];

    /**
     * 取得帳本的擁有者（快取欄位）。
     *
     * 註：owner_id 為 shop_user 中 role='owner' 的「快取欄位」，
     *     權威來源為 shop_user.role。寫入 owner_id 時，必須在同一個
     *     DB transaction 內同步寫入 shop_user(role='owner')。
     *     查詢擁有者時，優先用 ownerViaPivot()；
     *     owner() 僅用於「已知 owner_id 的快速查找」。
     *
     * 單帳本過渡期：owner_id 與 shop_user.role='owner' 目前完全一致，
     * 本方法與 ownerViaPivot() 回傳相同 user。多帳本啟用前，
     * 若新增「轉移擁有權」或「建立 shop」功能，需補同步機制。
     */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /**
	 * 以 shop_user 為權威來源取得擁有者。
	 *
	 * 與 owner() 的差異：owner() 讀 shops.owner_id（快取），
	 * 本存取器讀 shop_user.role='owner'（權威）。若兩者不一致，以本存取器為準。
	 *
	 * 呼叫方式：$shop->owner_via_pivot（蛇形命名）
	 * 或 $shop->ownerViaPivot（Laravel 會自動轉換）
	 */
	protected function ownerViaPivot(): Attribute
	{
		return Attribute::make(
			get: fn () => $this->users()->wherePivot('role', 'owner')->first()
		);
	}

    /**
     * 取得所有屬於此帳本的使用者。
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shop_user')
                    ->withPivot('role', 'joined_at')
                    ->withTimestamps();
    }

    /**
     * 取得此帳本下的所有幣別。
     */
    public function currencies(): HasMany
    {
        return $this->hasMany(Currency::class);
    }

    /**
     * 取得此帳本下的所有財務帳戶。
     */
    public function financialAccounts(): HasMany
    {
        return $this->hasMany(FinancialAccount::class);
    }
}