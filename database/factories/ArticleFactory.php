<?php

namespace Database\Factories;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Article>
 */
class ArticleFactory extends Factory
{
    public function definition(): array
    {
        $title = rtrim(fake()->unique()->sentence(5), '.');

        return [
            'category_id' => Category::factory(),
            'title' => $title,
            'slug' => Str::slug($title),
            'excerpt' => fake()->sentence(15),
            'body' => implode("\n\n", fake()->paragraphs(4)),
            'status' => Article::STATUS_PUBLISHED,
            'published_at' => now()->subDays(fake()->numberBetween(1, 60)),
        ];
    }

    public function draft(): static
    {
        return $this->state(['status' => Article::STATUS_DRAFT, 'published_at' => null]);
    }

    /** Draf yang dibuat AI lewat server MCP atas nama staf. */
    public function fromMcp(User $author, string $client = 'Claude'): static
    {
        return $this->draft()->state([
            'author_id' => $author->id,
            'source' => Article::SOURCE_MCP,
            'source_client' => $client,
        ]);
    }

    public function scheduled(): static
    {
        return $this->state(['published_at' => now()->addDays(3)]);
    }
}
