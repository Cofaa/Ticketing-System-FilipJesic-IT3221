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
     * Opis lokacije za prikaz, npr. "Amfiteatar, prizemlje".
     */
    protected function label(): Attribute
    {
        return Attribute::get(function () {
            $floor = match (true) {
                $this->floor === null => $this->building,
                $this->floor === 0 => 'prizemlje',
                default => $this->floor.'. sprat',
            };

            return $this->name.', '.$floor;
        });
    }
}
