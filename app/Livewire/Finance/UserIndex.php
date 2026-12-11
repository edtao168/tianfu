<?php // app/Livewire/Finance/UserIndex.php

namespace App\Livewire\Finance;

use App\Models\User;
use Livewire\Component;
use Livewire\WithFileUploads;
use Mary\Traits\Toast;
use Illuminate\Support\Facades\Storage;

class UserIndex extends Component
{
    use Toast, WithFileUploads;

    public ?User $user = null;

    public $name;
    public $phone;
    public $line_id;
    public $carrier_num;
    public $photo;
    public $photo_path;

    public function mount()
    {
        $this->user = auth()->user();
        $this->name = $this->user->name;
        $this->phone = $this->user->phone;
        $this->photo_path = $this->user->photo_path;
        $this->line_id = $this->user->contacts['line'] ?? null;
        $this->carrier_num = $this->user->contacts['carrier_num'] ?? null;
    }

    public function save()
    {
        $this->validate([
            'name' => 'required|string|max:255',
            'phone' => 'nullable|string|max:20',
            'photo' => 'nullable|image|max:2048',
        ]);

        $data = [
            'name' => $this->name,
            'phone' => $this->phone,
            'contacts' => [
                'line' => $this->line_id,
                'carrier_num' => $this->carrier_num,
            ],
        ];

        if ($this->photo) {
            // 刪除舊頭像（可選）
            if ($this->user->photo_path && Storage::disk('public')->exists($this->user->photo_path)) {
                Storage::disk('public')->delete($this->user->photo_path);
            }
            $data['photo_path'] = $this->photo->store('users', 'public');
        }

        $this->user->update($data);

        $this->success('個人資料已更新');
        $this->photo_path = $this->user->fresh()->photo_path;
        $this->photo = null;
    }

    public function render()
    {
        return view('livewire.finance.user-index', [
            'user' => $this->user,
        ])->layout('layouts.app');
    }
}