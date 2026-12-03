<?php // app/Models/User.php

namespace App\Models;

use App\Models\Partner;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'photo_path', 'phone', 'contacts', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'contacts' => 'array',
            'is_active' => 'boolean',
        ];
    }

    /**
     * 關聯到成員資料（暫保留，未來刪除 Partner 時一併移除）
     */
    public function partner()
    {
        return $this->hasOne(Partner::class);
    }

    public function shops()
    {
        return $this->belongsToMany(Shop::class, 'shop_user')
                    ->withPivot('role', 'joined_at')
                    ->withTimestamps();
    }

    /**
     * 獲取成員頭像（從 Partner 搬過來）
     */
    public function getAvatarUrl(): ?string
    {
        if ($this->photo_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($this->photo_path)) {
            return \Illuminate\Support\Facades\Storage::url($this->photo_path);
        }
        return null;
    }

    /**
     * 安全獲取聯絡資訊（從 Partner 搬過來）
     */
    public function getContact(string $key, ?string $default = null): ?string
    {
        return $this->contacts[$key] ?? $default;
    }

    /**
     * 獲取偏好的通知管道（從 Partner 搬過來）
     */
    public function getPreferredNotificationChannel(): string
    {
        return $this->getContact('notify_channel', 'line');
    }
}