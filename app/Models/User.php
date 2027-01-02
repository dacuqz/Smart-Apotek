<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    
    use HasApiTokens;
use HasFactory, Notifiable;

    public const AVAILABLE_PERMISSIONS = [
        'dashboard'    => 'Dashboard Operasional',
        'pos'          => 'Point of Sales',
        'reports'      => 'Laporan Penjualan & Obat Terlaris',
        'drugs_view'   => 'Lihat Master Obat & Stok',
        'drugs_manage' => 'Kelola Master Obat, Harga & Batch',
        'patients'     => 'Database Pasien',
        'receivables'  => 'Tagihan Bulanan BPJS & Klinik',
        'purchases'    => 'Pemesanan Distributor (PO) & Faktur',
        'opnames'      => 'Stock Opname',
        'expenses'     => 'Pengeluaran Operasional Apotek',
        'cashflows'    => 'Neraca & Arus Kas Bulanan',
        'settings'     => 'Setting Apotek & Kelola Akun',
    ];

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'permissions',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'permissions'       => 'array',
        ];
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->role === 'admin') {
            return true;
        }

        return in_array($permission,$this->permissions ?? [], true);
    }

    public function getAvatarUrlAttribute(): ?string
    {
        return $this->avatar_path ? asset('storage/' . $this->avatar_path) : null;
    }
}
