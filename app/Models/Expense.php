<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    protected $fillable = ["group_id", "user_id", "title", "amount"];

    public function group()
    {
        return $this->belongsTo(Group::class);
    }
}
