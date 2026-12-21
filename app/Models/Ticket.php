<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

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
     * kada vlasnik javi da problem nije rešen i in_progress -> open kada agent
     * vrati tiket u nedodeljene (ne može da ga reši). Zatvoren tiket je konačan.
     */
    public const TRANSITIONS = [
        'open' => ['in_progress'],
        'in_progress' => ['resolved', 'open'],
        'resolved' => ['closed', 'in_progress'],
        'closed' => [],
    ];

    /**
     * Statusi aktivnih (nezavršenih) i arhiviranih tiketa.
     */
    public const ACTIVE_STATUSES = ['open', 'in_progress'];

    public const ARCHIVED_STATUSES = ['resolved', 'closed'];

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

    /**
     * Pri brisanju tiketa brišu se i njegovi komentari i priloženi fajl.
     *
     * comments.ticket_id je strani ključ bez "cascade", pa baza ne dozvoljava
     * brisanje tiketa koji ima komentare. Brisanje je ovde, u modelu, da bi
     * važilo svuda (web, API, tinker), a ne samo u jednom kontroleru.
     */
    protected static function booted(): void
    {
        static::deleting(function (Ticket $ticket) {
            $ticket->comments()->delete();
        });

        static::deleted(function (Ticket $ticket) {
            if ($ticket->attachment_path) {
                // Fajl se briše tek kada transakcija uspe: ako baza vrati
                // brisanje (rollback), tiket mora i dalje da ima svoj prilog.
                DB::afterCommit(fn () => Storage::delete($ticket->attachment_path));
            }
        });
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

    // ---------------------------------------------------------------------
    // Lokalni scope-ovi
    //
    // Scope je imenovan, višekratno upotrebljiv deo upita. Metoda scopeActive()
    // se poziva kao Ticket::active() ili $query->active(): Laravel izostavlja
    // prefiks "scope" i sam prosleđuje upit ($query) kao prvi argument; ostali
    // argumenti su oni koje prosledimo pri pozivu, npr. ->assignedTo($agent).
    // Scope-ovi se mogu nizati: Ticket::visibleTo($user)->archived()->get().
    // ---------------------------------------------------------------------

    /**
     * Aktivni tiketi: otvoreni i u obradi.
     */
    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    /**
     * Arhivirani tiketi: rešeni i zatvoreni.
     */
    public function scopeArchived(Builder $query): void
    {
        $query->whereIn('status', self::ARCHIVED_STATUSES);
    }

    /**
     * Tiketi koje agent može da preuzme: otvoreni i bez agenta.
     */
    public function scopeUnassigned(Builder $query): void
    {
        $query->whereNull('agent_id')->where('status', 'open');
    }

    /**
     * Tiketi dodeljeni datom agentu.
     */
    public function scopeAssignedTo(Builder $query, User $agent): void
    {
        $query->where('agent_id', $agent->id);
    }

    /**
     * Tiketi koje je prijavio dati korisnik.
     */
    public function scopeReportedBy(Builder $query, User $user): void
    {
        $query->where('user_id', $user->id);
    }

    /**
     * Tiketi koje korisnik sme da vidi: korisnik samo svoje, agent i admin sve.
     * Isto pravilo kao TicketPolicy::view, ali kao upit nad listom.
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (! $user->isAdmin() && ! $user->isAgent()) {
            $query->reportedBy($user);
        }
    }
}
