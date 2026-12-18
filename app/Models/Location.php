<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Location extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name',
        'building',
        'floor',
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
            'floor' => 'integer',
        ];
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Sprat za prikaz: "prizemlje", "2. sprat", "podrum (-1)" ili "—".
     */
    protected function floorLabel(): Attribute
    {
        return Attribute::get(fn () => match (true) {
            $this->floor === null => '—',
            $this->floor === 0 => 'prizemlje',
            $this->floor < 0 => 'podrum ('.$this->floor.')',
            default => $this->floor.'. sprat',
        });
    }

    /**
     * Opis lokacije za prikaz, npr. "Amfiteatar, prizemlje".
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn () => $this->name.', '.($this->floor === null ? $this->building : $this->floor_label));
    }
}
