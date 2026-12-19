<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    //
    use HasFactory;

    protected $guarded = ['id'];

    public function bookings(){
        return $this->hasMany(Booking::class, 'promo_id');
    }

    public static function cariByKode(?string $kode): ?self
    {
        $kode = strtoupper(trim((string) $kode));
        if ($kode === '') {
            return null;
        }

        return static::query()
            ->whereRaw('UPPER(kode_promo) = ?', [$kode])
            ->first();
    }

    public function sisaKuota($excludeBookingId = null): ?int
    {
        $kuota = (int) $this->kuota;
        if ($kuota <= 0) {
            return null;
        }

        $query = $this->bookings()->where('status', '!=', 'cancelled');
        if ($excludeBookingId) {
            $query->where('id', '!=', $excludeBookingId);
        }

        return max(0, $kuota - $query->count());
    }

    public function alasanTidakValid($excludeBookingId = null): ?string
    {
        if (! $this->status_aktif) {
            return 'Promo sedang tidak aktif.';
        }

        $berlakuSampai = $this->berlaku_sampai
            ? Carbon::parse($this->berlaku_sampai)->endOfDay()
            : null;

        if (! $berlakuSampai || $berlakuSampai->lt(now())) {
            return 'Promo sudah kedaluwarsa.';
        }

        $sisa = $this->sisaKuota($excludeBookingId);
        if ($sisa !== null && $sisa <= 0) {
            return 'Kuota promo sudah habis.';
        }

        return null;
    }

    public function hitungDiskon($subtotal): int
    {
        $subtotal = max(0, (int) $subtotal);
        if ($subtotal === 0) {
            return 0;
        }

        $nilai = max(0, (int) $this->nilai_potongan);

        if (strtolower((string) $this->jenis_potongan) === 'persen') {
            $diskon = (int) floor($subtotal * min($nilai, 100) / 100);
        } else {
            $diskon = $nilai;
        }

        return min($diskon, $subtotal);
    }
}
