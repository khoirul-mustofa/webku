<?php

namespace App\Policies;

use App\Models\Article;
use App\Models\User;

/** Admin dan editor boleh mengelola semua artikel. */
class ArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isStaff();
    }

    public function update(User $user, Article $article): bool
    {
        return $user->isStaff();
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->isStaff();
    }
}
