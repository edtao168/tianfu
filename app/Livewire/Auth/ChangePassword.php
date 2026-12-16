<?php // app/Livewire/Auth/ChangePassword.php

namespace App\Livewire\Auth;

use App\Traits\WithAlert;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class ChangePassword extends Component
{
    use WithAlert;

    public string $current_password = '';
    public string $password = '';
    public string $password_confirmation = '';

    public function updatePassword(): void
    {
        $this->validate([
            'current_password' => ['required', 'current_password'],
            'password'         => ['required', 'string', 'min:6', 'confirmed', 'different:current_password'],
        ], [
            'current_password.required'         => '請輸入目前密碼',
            'current_password.current_password' => '目前密碼不正確',
            'password.required'                 => '請輸入新密碼',
            'password.min'                      => '新密碼至少需要 6 個字元',
            'password.confirmed'                => '兩次輸入的新密碼不一致',
            'password.different'                => '新密碼不可與目前密碼相同',
        ]);

        $user = Auth::user();
        if (!$user) {
            $this->showErrorAlert('錯誤', '請重新登入後再試');
            return;
        }

        $user->update([
            'password' => Hash::make($this->password),
        ]);

        // 重新產生 Session ID 避免 Session Fixation 風險，同時維持登入狀態
        request()->session()->regenerate();

        $this->reset(['current_password', 'password', 'password_confirmation']);
        $this->resetValidation();

        $this->showSuccess('密碼已成功更新');
    }

    public function render()
    {
        return view('livewire.auth.change-password')
            ->layout('layouts.app');
    }
}