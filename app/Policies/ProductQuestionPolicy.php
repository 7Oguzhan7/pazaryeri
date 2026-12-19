<?php

namespace App\Policies;

use App\Models\ProductQuestion;
use App\Models\User;

class ProductQuestionPolicy
{
    public function answer(User $user, ProductQuestion $question): bool
    {
        return $user->seller !== null && (int) $user->seller->id === (int) $question->seller_id;
    }
}
