<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entity: Notifikasi & Log Pengiriman (DPPL FR-02, N001-N005).
 *
 * @property Carbon $waktu_dikirim
 */
class Notifikasi extends Model
{
    protected $table = 'notifikasi';

    public const KATEGORI_TUGAS_BARU = 'tugas_baru';

    public const KATEGORI_PENGUMPULAN = 'pengumpulan';

    public const KATEGORI_PENILAIAN = 'penilaian';

    public const KATEGORI_DEADLINE = 'deadline';

    public const KATEGORI_MATERI = 'materi';

    public const KATEGORI_ZOOM = 'zoom';

    public const STATUS_BERHASIL = 'berhasil';

    public const STATUS_GAGAL = 'gagal';

    /** @var array<string, string> */
    public const KATEGORI_LABELS = [
        self::KATEGORI_TUGAS_BARU => 'Tugas Baru',
        self::KATEGORI_PENGUMPULAN => 'Pengumpulan',
        self::KATEGORI_PENILAIAN => 'Penilaian',
        self::KATEGORI_DEADLINE => 'Pengingat Deadline',
        self::KATEGORI_MATERI => 'Materi',
        self::KATEGORI_ZOOM => 'Zoom Meeting',
    ];

    protected $fillable = [
        'user_id',
        'matakuliah_id',
        'tugas_id',
        'kategori',
        'judul',
        'isi_pesan',
        'tautan',
        'sudah_dibaca',
        'status_kirim',
        'keterangan_log',
        'unique_key',
        'waktu_dikirim',
    ];

    protected function casts(): array
    {
        return [
            'sudah_dibaca' => 'boolean',
            'waktu_dikirim' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    /** @return BelongsTo<Tugas, $this> */
    public function tugas(): BelongsTo
    {
        return $this->belongsTo(Tugas::class, 'tugas_id');
    }

    /** Notifikasi yang berhasil terkirim milik pengguna tertentu. */
    public function scopeUntukPengguna(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId)
            ->where('status_kirim', self::STATUS_BERHASIL);
    }

    public function scopeBelumDibaca(Builder $query): Builder
    {
        return $query->where('sudah_dibaca', false);
    }

    public function scopeBerhasil(Builder $query): Builder
    {
        return $query->where('status_kirim', self::STATUS_BERHASIL);
    }

    public function scopeGagal(Builder $query): Builder
    {
        return $query->where('status_kirim', self::STATUS_GAGAL);
    }

    public function isGagal(): bool
    {
        return $this->status_kirim === self::STATUS_GAGAL;
    }

    /** @return array<string, string> */
    public static function kategoriLabels(): array
    {
        return [
            self::KATEGORI_TUGAS_BARU => __('lms.notification.categories.tugas_baru'),
            self::KATEGORI_PENGUMPULAN => __('lms.notification.categories.pengumpulan'),
            self::KATEGORI_PENILAIAN => __('lms.notification.categories.penilaian'),
            self::KATEGORI_DEADLINE => __('lms.notification.categories.deadline'),
            self::KATEGORI_MATERI => __('lms.notification.categories.materi'),
        ];
    }

    public function getKategoriLabelAttribute(): string
    {
        return self::kategoriLabels()[$this->kategori] ?? ucfirst(str_replace('_', ' ', $this->kategori));
    }

    public function getKategoriBadgeClassAttribute(): string
    {
        return match ($this->kategori) {
            self::KATEGORI_TUGAS_BARU => 'bg-danger-subtle text-danger',
            self::KATEGORI_PENGUMPULAN => 'bg-success-subtle text-success',
            self::KATEGORI_PENILAIAN => 'bg-info-subtle text-info-emphasis',
            self::KATEGORI_DEADLINE => 'bg-warning-subtle text-warning-emphasis',
            self::KATEGORI_MATERI => 'bg-primary-subtle text-primary',
            default => 'bg-secondary-subtle text-secondary',
        };
    }
}
