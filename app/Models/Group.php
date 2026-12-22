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
        "name", "color", "owner_id"
    ];

    public function owner()
    {
        return $this->belongsTo(User::class, "owner_id");
    }

    public function groupMembers()
    {
        return $this->hasMany(Member::class);
    }

    public function expenses()
    {
        return $this->hasMany(Expense::class);
    }

    public function hasMember($userId)
    {
        return $this->owner_id == $userId || $this->groupMembers()->where("user_id", $userId)->exists();
    }

    public function members()
    {
        return $this->belongsToMany(User::class, "group_members")->withTimestamps();
    }
}
