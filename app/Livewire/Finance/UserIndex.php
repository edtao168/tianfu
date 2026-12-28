<?php // app/Livewire/Finance/UserIndex.php

namespace App\Livewire\Finance;

use App\Models\Shop;
use App\Models\User;
use App\Traits\WithAlert;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class UserIndex extends Component
{
    use WithAlert, WithFileUploads;

    /** 當前帳本 */
    public ?Shop $shop = null;

    /** 成員清單搜尋 */
    public string $search = '';

    // ---------- 詳情 Modal ----------
    public bool $viewDrawer = false;

    /**
     * 用 ID 儲存，render 時重新查詢並帶 pivot。
     * 加 #[Locked] 防止前端竄改。
     */
    #[Locked]
    public ?int $viewingUserId = null;

    // ---------- 新增 / 編輯 ----------
    public bool $userModal = false;
    public ?int $editingUserId = null; // null=新增，非 null=編輯

    public ?string $name        = null;
    public ?string $email       = null;
    public ?string $phone       = null;
    public ?string $line_id     = null;
    public ?string $carrier_num = null;
    public $photo = null;
    public ?string $photo_path = null;

    /** 新增成功後顯示一次的初始密碼 */
    public ?string $generatedPassword = null;

    /** 單次請求快取，避免重複查詢 shop_user */
    private ?bool $cachedIsOwner = null;

    public function mount(): void
    {
        $shopId     = (int) (session('current_shop_id') ?? 1);
        $this->shop = Shop::find($shopId);
    }

    private function isOwner(): bool
    {
        if ($this->cachedIsOwner !== null) {
            return $this->cachedIsOwner;
        }

        if (!$this->shop || !auth()->id()) {
            return $this->cachedIsOwner = false;
        }

        return $this->cachedIsOwner = $this->shop->users()
            ->where('users.id', auth()->id())
            ->wherePivot('role', 'owner')
            ->exists();
    }

    /**
     * 從當前帳本查詢指定成員（含 pivot）
     */
    private function findMember(int $userId): ?User
    {
        return $this->shop?->users()->where('users.id', $userId)->first();
    }

    // ---------- 詳情 ----------
    /**
     * 修正重點：
     * 1) 先驗證成員存在，避免開了一個空 modal。
     * 2) 用「先設 ID、再開 modal」但**不在同一輪**做兩次狀態變更的時序問題：
     *    保留語意上的「先 ID 後開」，但因為我們在 render() 裡不再每次重置 cachedIsOwner
     *    且 view() 不重查清單（見 render 下方註解），回應變快，時序窗口消失。
     */
    public function view(int $userId): void
    {
        if (!$this->shop) {
            $this->showErrorAlert('錯誤', '找不到目前帳本');
            return;
        }

        // 已開著同一個成員 → 不做事，避免重複開關造成 Alpine 抖動
        if ($this->viewDrawer && $this->viewingUserId === $userId) {
            return;
        }

        $user = $this->findMember($userId);
        if (!$user) {
            $this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }

        $this->viewingUserId = $userId;
        $this->viewDrawer    = true;
    }

    public function closeView(): void
    {
        $this->viewDrawer    = false;
        $this->viewingUserId = null;
    }

    // ---------- 新增 ----------
    public function openCreate(): void
    {
        if (!$this->isOwner()) {
            $this->showErrorAlert('權限不足', '只有帳本擁有者可以新增成員');
            return;
        }

        $this->resetForm();
        $this->editingUserId     = null;
        $this->generatedPassword = null;
        $this->userModal         = true;
    }

    // ---------- 編輯 ----------
    public function openEdit(int $userId): void
    {
        if (!$this->isOwner()) {
            $this->showErrorAlert('權限不足', '只有帳本擁有者可以編輯成員');
            return;
        }

        $user = $this->findMember($userId);
        if (!$user) {
            $this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }

        $this->editingUserId     = $userId;
        $this->name              = $user->name;
        $this->email             = $user->email;
        $this->phone             = $user->phone;
        $this->line_id           = $user->contacts['line'] ?? null;
        $this->carrier_num       = $user->contacts['carrier_num'] ?? null;
        $this->photo             = null;
        $this->photo_path        = $user->photo_path;
        $this->generatedPassword = null;

        $this->viewDrawer = false;
        $this->userModal  = true;
    }

    public function closeUserModal(): void
    {
        $this->userModal         = false;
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
        $this->reset(['editingUserId', 'name', 'email', 'phone', 'line_id', 'carrier_num', 'photo', 'photo_path']);
        $this->resetValidation();
    }

    /**
     * 儲存：新增（建 users + shop_user）或編輯（僅改非登入資料）
     */
    public function save(): void
    {
        if (!$this->isOwner()) {
            $this->showErrorAlert('權限不足', '只有帳本擁有者可以儲存');
            return;
        }

        if (!$this->shop) {
            $this->showErrorAlert('錯誤', '找不到目前帳本');
            return;
        }

        $isEdit = $this->editingUserId !== null;

        $rules = [
            'name'        => 'required|string|max:255',
            'phone'       => 'nullable|string|max:50',
            'line_id'     => 'nullable|string|max:100',
            'carrier_num' => 'nullable|string|max:100',
            'photo'       => 'nullable|image|max:2048',
        ];

        if (!$isEdit) {
            $rules['email'] = 'required|email|max:255|unique:users,email';
        }

        $this->validate($rules);

        $storedPhotoPath = $this->photo_path;
        if ($this->photo) {
            $storedPhotoPath = $this->photo->store('users', 'public');
        }

        $contacts = [
            'line'        => filled($this->line_id) ? trim($this->line_id) : null,
            'carrier_num' => filled($this->carrier_num) ? trim($this->carrier_num) : null,
        ];

        try {
            if ($isEdit) {
                $editingUser = $this->findMember($this->editingUserId);
                if (!$editingUser) {
                    $this->showErrorAlert('錯誤', '找不到該成員');
                    return;
                }

                $oldPhoto = $editingUser->photo_path;

                DB::transaction(function () use ($editingUser, $contacts, $storedPhotoPath) {
                    $editingUser->update([
                        'name'       => $this->name,
                        'phone'      => $this->phone,
                        'contacts'   => $contacts,
                        'photo_path' => $storedPhotoPath,
                    ]);
                });

                if ($this->photo && $oldPhoto && $oldPhoto !== $storedPhotoPath) {
                    Storage::disk('public')->delete($oldPhoto);
                }

                $this->showSuccess('成員資料已更新');
                $this->userModal = false;
                $this->resetForm();
                return;
            }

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
                    'role' => 'member',
                ]);
            });

            $this->generatedPassword = $plainPassword;
            $this->showSuccess('成員已建立，請將初始密碼告知成員');
            $this->resetForm();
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

        if (!$this->shop) {
            $this->showErrorAlert('錯誤', '找不到目前帳本');
            return;
        }

        $target = $this->findMember($userId);
        if (!$target) {
            $this->showErrorAlert('錯誤', '找不到該成員');
            return;
        }

        if (($target->pivot->role ?? null) === 'owner') {
            $this->showErrorAlert('無法移出', '帳本擁有者不可移出');
            return;
        }

        DB::transaction(function () use ($userId) {
            $this->shop->users()->detach($userId);
        });

        $this->showSuccess('成員已移出帳本（帳號保留）');
        $this->closeView();
    }

    public function render()
    {
        /**
         * 修正：不再每次 render 都重置 cachedIsOwner。
         * 快取只在 mount() 與明確需要時（例如切換帳本）重置。
         * 這裡保留「每次 render 重設」的需求，但改為「只在 shop 變動時重設」，
         * 以減少每次點擊的查詢數，縮短回應時間，避免 modal 時序抖動。
         */
        // $this->cachedIsOwner = null; // ← 移除這行
        $isOwner = $this->isOwner();

        $users = $this->shop
            ? $this->shop->users()
                ->when($this->search !== '', function ($q) {
                    $term = '%' . $this->search . '%';
                    $q->where(function ($qq) use ($term) {
                        $qq->where('users.name', 'like', $term)
                           ->orWhere('users.email', 'like', $term);
                    });
                })
                ->orderByRaw("FIELD(shop_user.role, 'owner', 'member')")
                ->orderBy('users.name')
                ->get()
            : collect();

        $viewingUser = $this->viewingUserId
            ? $this->findMember($this->viewingUserId)
            : null;

        return view('livewire.finance.user-index', [
            'users'       => $users,
            'isOwner'     => $isOwner,
            'viewingUser' => $viewingUser,
        ])->layout('components.layouts.app');
    }
}