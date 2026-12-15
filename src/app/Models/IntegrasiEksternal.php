<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Entity: Integrasi Eksternal / Zoom Meeting (DPPL #6 FR-06).
 *
 * @property Carbon $waktu_mulai
 */
#[Hidden(['start_url'])]
class IntegrasiEksternal extends Model
{
    protected $table = 'integrasi_eksternal';

    public const PROVIDER_ZOOM = 'zoom';

    public const STATUS_TERJADWAL = 'terjadwal';

    public const STATUS_BERLANGSUNG = 'berlangsung';

    public const STATUS_SELESAI = 'selesai';

    public const STATUS_DIBATALKAN = 'dibatalkan';

    protected $fillable = [
        'matakuliah_id',
        'created_by',
        'kalender_id',
        'minggu_ke',
        'judul_meeting',
        'deskripsi',
        'waktu_mulai',
        'durasi',
        'provider',
        'zoom_meeting_id',
        'tautan_zoom',
        'start_url',
        'passcode',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'durasi' => 'integer',
            'minggu_ke' => 'integer',
        ];
    }

    /** @return BelongsTo<MataKuliah, $this> */
    public function mataKuliah(): BelongsTo
    {
        return $this->belongsTo(MataKuliah::class, 'matakuliah_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<Kalender, $this> */
    public function kalender(): BelongsTo
    {
        return $this->belongsTo(Kalender::class, 'kalender_id');
    }

    public function getWaktuSelesaiAttribute(): Carbon
    {
        return $this->waktu_mulai->copy()->addMinutes($this->durasi);
    }

    /**
     * Derive live meeting status from start time and duration unless manually cancelled.
     */
    public function getStatusDinamisAttribute(): string
    {
        if ($this->status === self::STATUS_DIBATALKAN) {
            return self::STATUS_DIBATALKAN;
        }

        $now = now();
        $end = $this->waktu_selesai;

        if ($now->lt($this->waktu_mulai)) {
            return self::STATUS_TERJADWAL;
        }

        if ($now->betweenIncluded($this->waktu_mulai, $end)) {
            return self::STATUS_BERLANGSUNG;
        }

        return self::STATUS_SELESAI;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status_dinamis) {
            self::STATUS_BERLANGSUNG => __('lms.zoom.status_live'),
            self::STATUS_SELESAI => __('lms.zoom.status_ended'),
            self::STATUS_DIBATALKAN => __('lms.zoom.status_cancelled'),
            default => __('lms.zoom.status_scheduled'),
        };
    }

    public function getStatusBadgeClassAttribute(): string
    {
        return match ($this->status_dinamis) {
            self::STATUS_BERLANGSUNG => 'bg-success-subtle text-success border border-success-subtle',
            self::STATUS_SELESAI => 'bg-secondary-subtle text-secondary',
            self::STATUS_DIBATALKAN => 'bg-danger-subtle text-danger',
            default => 'bg-primary-subtle text-primary border border-primary-subtle',
        };
    }

    public function isUpcomingOrLive(): bool
    {
        return in_array($this->status_dinamis, [self::STATUS_TERJADWAL, self::STATUS_BERLANGSUNG], true);
    }
}
