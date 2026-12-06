<?php
// File: app/Models/OperationalConfig.php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;

class OperationalConfig extends Model
{
    public const DEFAULT_CLOSING_TIME = '19:00';

    protected $table = 'operational_configs';

    protected $fillable = ['closing_time'];

    /**
     * Get the current config, creating a default if none exists.
     */
    public static function current(): static
    {
        return static::first() ?? static::create(['closing_time' => self::DEFAULT_CLOSING_TIME]);
    }

    /** Waktu tutup kolam pada tanggal tertentu. */
    public function closingTimeOn(CarbonInterface $date): CarbonInterface
    {
        return $date->copy()->setTimeFromTimeString($this->closing_time);
    }

    /** Sudah lewat jam tutup hari ini; berlaku sampai tengah malam. */
    public function isClosed(): bool
    {
        return now()->gte($this->closingTimeOn(now()));
    }

    /** Jam tutup dalam penulisan Indonesia, mis. "19.00". */
    public function closingTimeLabel(): string
    {
        return str_replace(':', '.', $this->closing_time);
    }
}
