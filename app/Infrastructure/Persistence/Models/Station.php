<?php

namespace App\Infrastructure\Persistence\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    protected $fillable = [
        'code',
        'name',
    ];

    public function transferEvents(): HasMany
    {
        return $this->hasMany(TransferEvent::class);
    }
}
