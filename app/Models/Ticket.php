<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Ticket extends Model
{
    use HasFactory;

    /**
     * Statusi tiketa redom kojim tiket prolazi, sa nazivima za prikaz.
     */
    public const STATUSES = [
        'open' => 'Otvoren',
        'in_progress' => 'U obradi',
        'resolved' => 'Rešen',
        'closed' => 'Zatvoren',
    ];

    /**
     * Dozvoljeni prelazi statusa (dijagram stanja tiketa):
     * open -> in_progress -> resolved -> closed, uz resolved -> in_progress
     * kada vlasnik javi da problem nije rešen. Zatvoren tiket je konačan.
     */
    public const TRANSITIONS = [
        'open' => ['in_progress'],
        'in_progress' => ['resolved'],
        'resolved' => ['closed', 'in_progress'],
        'closed' => [],
    ];

    public const PRIORITIES = [
        'low' => 'Nizak',
        'medium' => 'Srednji',
        'high' => 'Visok',
    ];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'title',
        'description',
        'attachment_path',
        'priority',
        'status',
        'user_id',
        'agent_id',
        'category_id',
        'location_id',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'id' => 'integer',
            'user_id' => 'integer',
            'agent_id' => 'integer',
            'category_id' => 'integer',
            'location_id' => 'integer',
        ];
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function agent(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * Broj tiketa za prikaz, npr. HD-007.
     */
    protected function number(): Attribute
    {
        return Attribute::get(fn () => 'HD-'.str_pad((string) $this->id, 3, '0', STR_PAD_LEFT));
    }

    protected function statusLabel(): Attribute
    {
        return Attribute::get(fn () => self::STATUSES[$this->status] ?? $this->status);
    }

    protected function priorityLabel(): Attribute
    {
        return Attribute::get(fn () => self::PRIORITIES[$this->priority] ?? $this->priority);
    }

    /**
     * Da li dijagram stanja dozvoljava prelaz iz trenutnog statusa u $status.
     */
    public function canTransitionTo(string $status): bool
    {
        return in_array($status, self::TRANSITIONS[$this->status] ?? [], true);
    }
}
