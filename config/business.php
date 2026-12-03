<?php

return [
    /*
    |--------------------------------------------------------------------------
    | 幣別主題色：目前只定義red、orange、green、blue、purple

    |--------------------------------------------------------------------------
    */
    'currency_theme_map' => [
        'TWD' => 'blue',
        'CNY' => 'red', 
        'HKD' => 'orange',
        'USD' => 'green',
		'CAD' => 'red',
		'EUR' => 'orange',
		'GBP' => 'purple',
		'AUD' => 'green',
		'CHF' => 'purple',
    ],

    /*
    |--------------------------------------------------------------------------
    | 帳戶類型 (Account Types)
    |--------------------------------------------------------------------------
    | 每個類型包含：顯示名稱、圖示、主題色
    */
    'account_types' => [
        'cash' => [
            'name'  => '現金',
            'icon'  => 'heroicon-o-currency-dollar',
            'theme' => 'orange',
        ],
        'bank' => [
            'name'  => '銀行',
            'icon'  => 'heroicon-o-building-library',
            'theme' => 'blue',
        ],
        'e-wallet' => [
            'name'  => '電子支付',
            'icon'  => 'heroicon-o-device-phone-mobile',
            'theme' => 'green',
        ],
        'securities' => [
            'name'  => '證券',
            'icon'  => 'heroicon-o-arrow-trending-up',
            'theme' => 'purple',
        ],
    ],
	
	// 收支統計卡片的主題映射（原寫死於 Blade）
    'period_theme_map' => [
        'today' => 'blue',
        'month' => 'green',
        'year'  => 'purple',
    ],

    // 幣別主題色 → Tailwind 色票名稱映射（原寫死於 Blade）
    // 註：key 為 currency_theme_map 的值（blue/red/green/purple/orange），
    //     value 為 Tailwind 色票（sky/rose/emerald/violet/orange）。
    'currency_tailwind_color_map' => [
        'blue'   => 'sky',
        'red'    => 'rose',
        'green'  => 'emerald',
        'purple' => 'violet',
        'orange' => 'orange',
    ],
	
	    /*
    |--------------------------------------------------------------------------
    | 新帳本建立時的預設幣別與初始匯率
    |--------------------------------------------------------------------------
    | 註：這是「初始值」，僅在註冊建立新帳本時寫入 currencies 表一次。
    |     寫入後，currencies.rate 為當前匯率的權威來源，使用者可更新。
    |     CurrencyService 從 DB 讀取當前匯率，不讀此 config。
    |
    |     每筆結構：
    |       name    => 顯示名稱
    |       symbol  => 符號
    |       rate    => 初始匯率（相對基準幣別）
    |       is_base => 是否為基準幣別（每個帳本應恰有一個 true）
    */
    'default_currencies' => [
        'TWD' => [
            'name'    => '新台幣',
            'symbol'  => 'NT$',
            'rate'    => 1.000000,
            'is_base' => true,
        ],
        'CNY' => [
            'name'    => '人民幣',
            'symbol'  => '¥',
            'rate'    => 4.690000,
            'is_base' => false,
        ],
        'USD' => [
            'name'    => '美元',
            'symbol'  => '$',
            'rate'    => 32.150000,
            'is_base' => false,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | 其他業務邏輯預留
    |--------------------------------------------------------------------------
    */
    'payment_methods' => [],
    'expense_items' => [],
    'backup_paths' => [],
];