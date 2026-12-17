<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Person extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function factors()
    {
        return $this->hasMany(Factor::class);
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function lastDateTransaction()
    {
        return $this->account->documentRows->last()->created_at->format('Y-m-d');//->orderByDesc('id')->first()->created_at;
    }
}
