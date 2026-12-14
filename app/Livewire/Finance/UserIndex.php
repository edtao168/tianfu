<?php // app/Livewire/Finance/UserIndex.php

namespace App\Livewire\Finance;

use App\Models\Shop;
use App\Models\User;
use App\Traits\WithAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class UserIndex extends Component
{
	use WithAlert, WithFileUploads;

    /** 當前帳本 */
    public ?Shop $shop = null;

    /** 成員清單搜尋 */
    public string $search = '';

    // ---------- 詳情抽屜 ----------
    public bool $viewDrawer = false;
    public ?User $viewingUser = null;

    // ---------- 新增 / 編輯抽屜 ----------
    public bool $userModal = false;
    public ?User $editingUser = null; // null=新增，非 null=編輯

    public ?string $name        = null;
    public ?string $email       = null;
    public ?string $phone       = null;
    public ?string $line_id     = null;
    public ?string $carrier_num = null;
    public $photo = null;
    public ?string $photo_path = null;

    /** 新增成功後顯示一次的初始密碼 */
    public ?string $generatedPassword = null;

    public function mount(): void
    {
        $shopId     = (int) (session('current_shop_id') ?? 1);
        $this->shop = Shop::find($shopId);
    }

    /**
     * 當前登入者是否為本帳本 owner
     */
    private function isOwner(): bool
    {
        if (!$this->shop) {
            return false;
        }
        return $this->shop->users()
            ->where('users.id', auth()->id())
            ->wherePivot('role', 'owner')
            ->exists();
    }

    // ---------- 詳情 ----------
    public function view(int $userId): void
    {
        $user = $this->shop?->users()->where('users.id', $userId)->first();
        if (!$user) {
			$this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }
        $this->viewingUser = $user;
        $this->viewDrawer  = true;
    }

    public function closeView(): void
    {
        $this->viewDrawer  = false;
        $this->viewingUser = null;
    }

    // ---------- 新增 ----------
    public function openCreate(): void
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以新增用戶');
            return;
        }
        $this->resetForm();
        $this->editingUser       = null;
        $this->generatedPassword = null;
        $this->userModal        = true;
    }

    // ---------- 編輯 ----------
    public function openEdit(int $userId): void
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以編輯成員');
            return;
        }

        $user = $this->shop?->users()->where('users.id', $userId)->first();
        if (!$user) {
            $this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }

        $this->editingUser = $user;
        $this->name        = $user->name;
        $this->email       = $user->email;
        $this->phone       = $user->phone;
        $this->line_id     = $user->contacts['line'] ?? null;
        $this->carrier_num = $user->contacts['carrier_num'] ?? null;
        $this->photo       = null;
        $this->photo_path  = $user->photo_path;
        $this->generatedPassword = null;

        $this->viewDrawer = false;
        $this->userModal = true;
    }

    public function closeUserModal(): void
    {
        $this->userModal        = false;
        $this->generatedPassword = null;
        $this->resetForm();
    }
	
	public function updatedUserModal($value): void
	{
		if (!$value) {
			$this->generatedPassword = null;
			$this->resetForm();
		}
	}

    private function resetForm(): void
    {
        $this->reset(['editingUser', 'name', 'email', 'phone', 'line_id', 'carrier_num', 'photo', 'photo_path']);
        $this->resetValidation();
    }

    /**
     * 儲存：新增（建 users + shop_user）或編輯（僅改個人資料）
     */
    public function save(): void
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以儲存');
            return;
        }

        $isEdit = $this->editingUser !== null;
        $ignoreId = $this->editingUser?->id ?? 'NULL';

        $rules = [
            'name'  => 'required|string|max:255',
            'phone' => 'nullable|string|max:50',
            'photo' => 'nullable|image|max:2048',
        ];

        if (!$isEdit) {
            // 新增：email 必填且唯一
            $rules['email'] = 'required|email|max:255|unique:users,email';
        }

        $this->validate($rules);

        // 頭像處理
        $storedPhotoPath = $this->photo_path;
        if ($this->photo) {
            $storedPhotoPath = $this->photo->store('users', 'public');
        }

        $contacts = [
            'line'        => $this->line_id,
            'carrier_num' => $this->carrier_num,
        ];

        try {
            if ($isEdit) {
                // ---------- 編輯：只改個人資料（email、role 不可改） ----------
                $oldPhoto = $this->editingUser->photo_path;

                $this->editingUser->update([
                    'name'       => $this->name,
                    'phone'      => $this->phone,
                    'contacts'   => $contacts,
                    'photo_path' => $storedPhotoPath,
                ]);

                if ($this->photo && $oldPhoto && $oldPhoto !== $storedPhotoPath) {
                    Storage::disk('public')->delete($oldPhoto);
                }

				$this->showSuccess('成員資料已更新');
                $this->userModal = false;
                $this->resetForm();
                return;
            }

            // ---------- 新增：建 users + shop_user（transaction） ----------
            $plainPassword = Str::password(10, symbols: false);

            DB::transaction(function () use ($plainPassword, $storedPhotoPath, $contacts) {
                $user = User::create([
                    'name'       => $this->name,
                    'email'      => $this->email,
                    'password'   => Hash::make($plainPassword),
                    'phone'      => $this->phone,
                    'contacts'   => $contacts,
                    'photo_path' => $storedPhotoPath,
                    'is_active'  => true,
                ]);

                $this->shop->users()->attach($user->id, [
                    'role'      => 'member',
                    'joined_at' => now(),
                ]);
            });

            $this->generatedPassword = $plainPassword;
			$this->showSuccess('用戶已建立，請將初始密碼告知家人');
            $this->resetForm();
            // 注意：不關閉抽屜，讓使用者看到初始密碼
        } catch (\Throwable $e) {
            report($e);
			$this->showErrorAlert('儲存失敗', $e->getMessage());
        }
    }

    /**
     * 移出成員：從 shop_user 移除，保留 users 帳號。owner 不可移出。
     */
    public function removeMember(int $userId): void
    {
        if (!$this->isOwner()) {
			$this->showErrorAlert('權限不足', '只有帳本擁有者可以移出成員');
            return;
        }

        $target = $this->shop?->users()->where('users.id', $userId)->first();
        if (!$target) {
			$this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }

        if (($target->pivot->role ?? null) === 'owner') {
			$this->showErrorAlert('無法移出', '帳本擁有者不可移出');
            return;
        }

        $this->shop->users()->detach($userId);

		$this->showSuccess('成員已移出帳本（帳號保留）');
        $this->closeView();
    }

    public function render()
    {
        $users = $this->shop
            ? $this->shop->users()
                ->when($this->search !== '', function ($q) {
                    $term = '%' . $this->search . '%';
                    $q->where(function ($qq) use ($term) {
                        $qq->where('users.name', 'like', $term)
                           ->orWhere('users.email', 'like', $term);
                    });
                })
                ->orderByRaw("FIELD(shop_user.role, 'owner', 'admin', 'member')")
                ->orderBy('users.name')
                ->get()
            : collect();

        return view('livewire.finance.user-index', [
            'users'   => $users,
            'isOwner' => $this->isOwner(),
        ])->layout('layouts.app');
    }
}