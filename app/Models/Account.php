<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    use HasFactory;

    public function person()
    {
        return $this->hasOne(Person::class);
    }

    public function documentRows()
    {
        return $this->hasMany(documentRows::class,'detail_account_id');
    }

    protected $fillable = ['name','type','code','branch_id','account_id'];
}
