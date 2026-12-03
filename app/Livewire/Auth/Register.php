<?php
// app/Livewire/Auth/Register.php

namespace App\Livewire\Auth;

use App\Models\User;
use App\Models\Shop;
use App\Models\Currency;
use App\Models\Category;                    // ← 新增
use App\Models\CategoryTemplate;            // ← 新增（取代 \App\Models\CategoryTemplate 的全域寫法）
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;         // ← 新增（取代 \Log）
use Illuminate\Validation\Rules\Password;
use Livewire\Component;

class Register extends Component
{
    public string $name = '';
    public string $email = '';
    public string $password = '';
    public string $password_confirmation = '';

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required' => '請輸入姓名',
            'email.required' => '請輸入電子郵件',
            'email.email' => '請輸入有效的電子郵件地址',
            'email.unique' => '此電子郵件已被註冊',
            'password.required' => '請輸入密碼',
            'password.confirmed' => '兩次輸入的密碼不一致',
        ];
    }

    public function register()
    {
        $this->validate();

        // 整個註冊流程包在同一個 transaction 內：
        // user、shop、shop_user、currencies、categories 要嘛全成功，要嘛全回滾。
        $shop = DB::transaction(function () {
            // 1. 建立使用者
            $user = User::create([
                'name' => $this->name,
                'email' => $this->email,
                'password' => Hash::make($this->password),
            ]);

            // 2. 建立預設帳本
            $shop = Shop::create([
                'name' => $this->name . ' 的帳本',
                'description' => '預設記帳本',
                'owner_id' => $user->id,
            ]);

            // 3. 將使用者加入帳本（多對多關聯）
            $shop->users()->attach($user->id, [
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            // 4. 建立預設幣別（依 config 設定）
            $this->createDefaultCurrencies($shop->id);

            // 5. 複製預設分類（依 category_templates）
            $this->createDefaultCategories($shop->id);

            return $shop;
        });

        // 6. 設定當前帳本到 session
        session(['current_shop_id' => $shop->id]);

        // 7. 登入並跳轉
        Auth::login($shop->owner);

        return redirect()->intended('/');
    }

    /**
     * 為新帳本建立預設幣別。
     *
     * 依 config('business.default_currencies') 建立，不在此寫死幣別清單。
     * 註：此處寫入的 rate 為「初始匯率」，寫入後 currencies.rate 為
     *     當前匯率的權威來源，使用者可更新，CurrencyService 從 DB 讀取。
     */
    protected function createDefaultCurrencies(int $shopId): void
    {
        $defaults = config('business.default_currencies', []);

        if (empty($defaults)) {
            Log::warning('config/business.default_currencies 為空，新帳本將無預設幣別', [
                'shop_id' => $shopId,
            ]);
            return;
        }

        foreach ($defaults as $code => $data) {
            Currency::create([
                'shop_id'   => $shopId,
                'code'      => $code,
                'name'      => $data['name'],
                'symbol'    => $data['symbol'],
                'rate'      => $data['rate'],
                'is_base'   => $data['is_base'],
                'is_active' => true,
            ]);
        }
    }

    /**
     * 為新帳本複製預設分類。
     *
     * 來源：category_templates 表（全域範本，不屬於任何帳本）。
     * 樹狀複製：先複製大類，記錄舊→新 id 對應，再複製子類。
     */
    protected function createDefaultCategories(int $shopId): void
    {
        $templates = CategoryTemplate::query()
            ->orderByRaw('parent_id IS NOT NULL')  // 大類先，子類後
            ->orderBy('id')
            ->get();

        if ($templates->isEmpty()) {
            Log::warning('category_templates 為空，新帳本將無預設分類', [
                'shop_id' => $shopId,
            ]);
            return;
        }

        $idMap = [];  // template.id → category.id

        foreach ($templates as $template) {
            $newParentId = null;
            if ($template->parent_id !== null) {
                if (!isset($idMap[$template->parent_id])) {
                    Log::warning('分類複製：父類尚未複製，跳過子類', [
                        'template_id' => $template->id,
                        'parent_id'   => $template->parent_id,
                    ]);
                    continue;
                }
                $newParentId = $idMap[$template->parent_id];
            }

            $new = Category::create([
                'shop_id'    => $shopId,
                'user_id'    => null,       // 系統預設分類，無建立者
                'parent_id'  => $newParentId,
                'name'       => $template->name,
                'type'       => $template->type,
                'icon'       => $template->icon,
                'sort_order' => $template->sort_order,
                'is_active'  => $template->is_active,
                'is_default' => true,
            ]);

            $idMap[$template->id] = $new->id;
        }
    }

    public function render()
    {
        return view('livewire.auth.register')
            ->layout('layouts.guest');
    }
}