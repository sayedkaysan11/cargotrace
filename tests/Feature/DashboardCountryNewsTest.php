<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ExternalNewsArticle;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCargoData;
use Tests\TestCase;

class DashboardCountryNewsTest extends TestCase
{
    use CreatesCargoData, RefreshDatabase;

    public function test_guest_cannot_read_country_news(): void
    {
        $this->getJson(route('dashboard.country-news', ['country' => 'Indonesia']))
            ->assertUnauthorized();
    }

    public function test_country_news_returns_recent_matching_headlines_only(): void
    {
        $this->createArticle('Indonesia port strike threatens cargo schedules');
        $this->createArticle('Australia port expansion agreement announced');
        $this->createArticle('Indonesia records export growth', now()->subDays(40));

        $this->actingAs($this->makeUser(UserRole::Admin))
            ->getJson(route('dashboard.country-news', ['country' => 'Indonesia']))
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Indonesia port strike threatens cargo schedules');
    }

    public function test_country_news_rejects_blank_country_name(): void
    {
        $this->actingAs($this->makeUser(UserRole::Admin))
            ->getJson(route('dashboard.country-news', ['country' => '']))
            ->assertUnprocessable();
    }

    private function createArticle(string $title, mixed $publishedAt = null): void
    {
        ExternalNewsArticle::create([
            'title' => $title,
            'summary' => 'Supply chain update',
            'source' => 'Test news',
            'category' => 'Logistics',
            'article_url' => 'https://example.test/'.sha1($title),
            'url_hash' => hash('sha256', $title),
            'title_hash' => hash('sha256', 'title-'.$title),
            'published_at' => $publishedAt ?? now(),
            'synced_at' => now(),
        ]);
    }
}
