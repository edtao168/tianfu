<?php
// app/Livewire/Auth/Login.php

namespace App\Livewire\Auth;

use Livewire\Component;
use Illuminate\Support\Facades\Auth;

class Login extends Component
{
    public string $email = '';
    public string $password = '';
    public bool $remember = false;

    protected $rules = [
        'email' => 'required|email',
        'password' => 'required|min:6',
    ];

    protected $messages = [
        'email.required' => '請輸入電子郵件',
        'email.email' => '請輸入有效的電子郵件地址',
        'password.required' => '請輸入密碼',
        'password.min' => '密碼至少需要6個字元',
    ];

	public function login()
	{
		$this->validate();

		if (Auth::attempt([
			'email' => $this->email,
			'password' => $this->password,
		], $this->remember)) {
			session()->regenerate();

			// 登入後設定當前帳本：取該 user 所屬的第一個 shop。
			// 註：單帳本過渡期每個 user 僅 1 個 shop，此處等價於「該 user 的 shop」。
			//     多帳本啟用後，應改為「上次使用的 shop」或「預設 shop」，
			//     並搭配 UI 切換器。
			$user = Auth::user();
			$currentShopId = $user->shops()->value('shops.id') ?? 1;
			session(['current_shop_id' => $currentShopId]);

			return redirect()->intended('/');
		}

		$this->addError('email', '帳號或密碼錯誤，請重新輸入');
		$this->password = '';
	}

    public function render()
    {
        return view('livewire.auth.login')
            ->layout('layouts.guest');
    }
}