<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Follow extends Model
{
    //

    // your following
    public function userDoingTheFollowing() {
        return $this->belongsTo(User::class, "user_id");
    }

    // your followers
    public function userBeingFollowed() {
        return $this->belongsTo(User::class, "followeduser");
    }
}
