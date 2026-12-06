<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Throwable;

class Tournament extends Model
{
    use HasFactory;

    public const CURRENT_CACHE_KEY = 'bosfest.active_tournament';

    /** @var array<string, string> */
    public const ALLOWED_FONTS = [
        'DM Sans' => 'DM+Sans:wght@400;500;600;700;800',
        'Plus Jakarta Sans' => 'Plus+Jakarta+Sans:wght@400;500;600;700;800',
        'Inter' => 'Inter:wght@400;500;600;700;800',
        'Poppins' => 'Poppins:wght@400;500;600;700;800',
        'Outfit' => 'Outfit:wght@400;500;600;700;800',
    ];

    protected static ?self $memoizedCurrent = null;

    protected static bool $hasMemoizedCurrent = false;

    protected $fillable = [
        'slug',
        'name',
        'subtitle',
        'logo_path',
        'theme_font',
        'primary_color',
        'half_duration',
        'break_duration',
        'extra_duration',
        'penalty_kickers',
        'extra_kickers',
        'yellow_card_limit',
        'red_card_suspension',
        'payment_account_info',
        'show_photos',
        'show_timer',
        'accounts_note',
        'schedule_published_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'show_photos' => 'boolean',
            'show_timer' => 'boolean',
            'is_active' => 'boolean',
            'schedule_published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::clearCache());
        static::deleted(fn () => static::clearCache());
    }

    public static function current(): ?self
    {
        if (static::$hasMemoizedCurrent) {
            return static::$memoizedCurrent;
        }

        try {
            $tournament = Cache::remember(static::CURRENT_CACHE_KEY, now()->addSeconds(60), function () {
                return static::query()->where('is_active', true)->first()
                    ?? static::query()->first();
            });
        } catch (Throwable) {
            return null;
        }

        static::$memoizedCurrent = $tournament;
        static::$hasMemoizedCurrent = true;

        return $tournament;
    }

    public static function clearCache(): void
    {
        static::$memoizedCurrent = null;
        static::$hasMemoizedCurrent = false;

        try {
            Cache::forget(static::CURRENT_CACHE_KEY);
        } catch (Throwable) {
            // Ignore cache driver unavailability during bootstrap/migrations
        }
    }

    public function safeThemeFont(): string
    {
        return array_key_exists($this->theme_font, self::ALLOWED_FONTS)
            ? $this->theme_font
            : 'DM Sans';
    }

    public function googleFontHref(): string
    {
        $query = self::ALLOWED_FONTS[$this->safeThemeFont()] ?? self::ALLOWED_FONTS['DM Sans'];

        return 'https://fonts.googleapis.com/css2?family='.$query.'&display=swap';
    }

    public function logoUrl(): ?string
    {
        if (! $this->logo_path) {
            return null;
        }

        if (str_starts_with($this->logo_path, 'http://') || str_starts_with($this->logo_path, 'https://')) {
            return $this->logo_path;
        }

        return Storage::disk('public')->url($this->logo_path);
    }

    public function teams(): HasMany
    {
        return $this->hasMany(Team::class)->orderBy('slot_number');
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class)->orderBy('match_number');
    }

    public function supporterBoard(): HasOne
    {
        return $this->hasOne(SupporterBoard::class);
    }

    public function ticketBookings(): HasMany
    {
        return $this->hasMany(TicketBooking::class)->latest();
    }

    public function newsPosts(): HasMany
    {
        return $this->hasMany(NewsPost::class)->latest();
    }

    public function galleryPhotos(): HasMany
    {
        return $this->hasMany(GalleryPhoto::class)->latest();
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest();
    }
}
