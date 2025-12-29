<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'url',
        'contact_email',
        'marketing_manager_email',
        'ftp_source_id',
        'region_id',
        'api_key',
        'api_secret',
        'api_active',
        'api_key_last_used',
    ];

    protected $casts = [
        'api_active' => 'boolean',
        'api_key_last_used' => 'datetime',
    ];

    // Removed $hidden for api_secret since we're storing it in plain text for dev

    protected static function boot()
    {
        parent::boot();

        // Auto-generate API credentials when creating a new store
        static::creating(function ($store) {
            if (empty($store->api_key)) {
                $store->api_key = self::generateApiKey();
            }
            if (empty($store->api_secret)) {
                $store->api_secret = self::generateApiSecret();
            }
        });
    }

    /**
     * Generate a unique API key
     */
    public static function generateApiKey(): string
    {
        do {
            $key = 'sk_' . Str::random(48);
        } while (self::where('api_key', $key)->exists());

        return $key;
    }

    /**
     * Generate API secret (plain text, no hashing for dev)
     */
    public static function generateApiSecret(): string
    {
        return Str::random(64);
    }

    /**
     * Regenerate API credentials
     */
    public function regenerateCredentials(): array
    {
        $newSecret = self::generateApiSecret();

        $this->api_key = self::generateApiKey();
        $this->api_secret = $newSecret; // Plain text
        $this->save();

        return [
            'api_key' => $this->api_key,
            'api_secret' => $newSecret, // Return plain text
        ];
    }

    /**
     * Removed setApiSecretAttribute since no hashing for dev
     */

    /**
     * Verify API secret (direct comparison for dev)
     */
    public function verifyApiSecret(string $secret): bool
    {
        return $secret === $this->api_secret;
    }

    /**
     * Update last used timestamp
     */
    public function updateLastUsed(): void
    {
        $this->api_key_last_used = now();
        $this->save();
    }

    /**
     * Check if API is active
     */
    public function isApiActive(): bool
    {
        return $this->api_active;
    }

    /**
     * Relationships
     */
    // public function region()
    // {
    //     return $this->belongsTo(Region::class);
    // }

    public function region()
    {
        return $this->belongsTo(Region::class, 'region_id', 'id');
    }

    public function ftpSource()
    {
        return $this->belongsTo(FtpSource::class);
    }
}
