<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DonorSchedule extends Model
{
    protected $fillable = [
        'title', 'location', 'address', 'schedule_date', 'start_time',
        'end_time', 'quota', 'status', 'amount', 'registration_closes_at',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'registration_closes_at' => 'datetime',
        ];
    }

    public function isRegistrationOpen(): bool
    {
        if ($this->registration_closes_at === null) {
            return false;
        }

        return $this->registration_closes_at->isFuture();
    }

    public function getMapAddressAttribute(): string
    {
        $location = trim((string) $this->location);

        if (! filter_var($location, FILTER_VALIDATE_URL)) {
            return $location;
        }

        $query = [];
        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);

        foreach (['query', 'q', 'destination', 'daddr'] as $key) {
            if (! empty($query[$key]) && is_string($query[$key])) {
                return trim($query[$key]);
            }
        }

        $path = (string) parse_url($location, PHP_URL_PATH);

        if (preg_match('~/(?:maps/)?(?:place|search)/([^/?]+)~i', $path, $matches)) {
            $address = urldecode($matches[1]);

            return trim(str_replace('_', ' ', $address));
        }

        return 'Lihat lokasi di Google Maps';
    }

    public function getDisplayAddressAttribute(): string
    {
        if (filled($this->address)) {
            return $this->address;
        }

        return $this->map_address;
    }

    public function getMapUrlAttribute(): ?string
    {
        if (filter_var($this->location, FILTER_VALIDATE_URL)) {
            return $this->location;
        }

        return null;
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(DonorRegistration::class);
    }
}
