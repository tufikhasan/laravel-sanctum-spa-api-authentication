<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Str;

abstract class BaseModel extends Model
{
    use HasFactory;
    protected $keyType = 'string';
    public $incrementing = false;

    protected static function booted()
    {
        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = static::generateUniqueId($model);
            }
        });
    }

    protected static function generateUniqueId($model): string
    {
        do {
            $id = Str::random(15);
        } while ($model->where('id', $id)->exists());

        return $id;
    }
}
