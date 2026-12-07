<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Group extends Model
{
    /** @use HasFactory<\Database\Factories\GroupFactory> */
    use HasFactory;

    protected $fillable = [
        "title","color","user_id"
    ];

    public function owner(){
        return $this->belongsTo(User::class, "user_id");
    }
    public function members(){
        return $this->belongsToMany(User::class, "members");
    }
}
