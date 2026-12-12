<?php

namespace Tests\Feature;

use App\Enums\LicenseEdition;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Services\Licenses\LicenseActivationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\UsesLicenseSigningKey;
use Tests\TestCase;

class LicenseActivationApiTest extends TestCase
{
    use RefreshDatabase;
    use UsesLicenseSigningKey;

    protected function setUp(): void
    {
        parent::setUp();

        $this->useLicenseSigningKey();
        config(['app.url' => 'https://rakitide.my.id']);
    }

    public function test_activation_returns_a_signed_token_for_the_reported_domain(): void
    {
        $license = License::factory()->forApp(edition: LicenseEdition::Lite)->create();

        $response = $this->postJson('/api/license/activate', [
            'license_key' => strtolower($license->key),
            'domain' => 'www.SMPN1.sch.id',
            'app_url' => 'https://www.smpn1.sch.id',
            'app_code' => 'web-school',
            'app_version' => '3.0.0',
        ])->assertOk()->assertJsonStructure(['token', 'message']);

        $token = $this->decodeLicenseToken($response->json('token'));

        $this->assertSame(['typ' => 'JWT', 'alg' => 'RS256', 'kid' => 'test-key'], $token['header']);
        $this->assertSame('www.SMPN1.sch.id', $token['claims']['aud']);
        $this->assertSame('https://rakitide.my.id', $token['claims']['iss']);
        $this->assertSame($license->public_id, $token['claims']['sub']);
        $this->assertSame('web-school', $token['claims']['app']);
        $this->assertSame('lite', $token['claims']['edition']);
        $this->assertSame(30 * 86400, $token['claims']['exp'] - $token['claims']['iat']);
        $this->assertStringNotContainsString($license->key, $response->json('token'));

        $activation = $license->activations()->sole();
        $this->assertSame('smpn1.sch.id', $activation->domain);
        $this->assertSame('3.0.0', $activation->app_version);
    }

    public function test_recheck_from_the_same_domain_does_not_use_another_slot(): void
    {
        $license = License::factory()->forApp(activationLimit: 1)->create();

        $this->activate($license, 'smpn1.sch.id')->assertOk();
        $this->travel(7)->days();
        $this->activate($license, 'www.smpn1.sch.id')->assertOk();

        $activation = $license->activations()->sole();
        $this->assertSame('www.smpn1.sch.id', $activation->reported_domain);
        $this->assertTrue($activation->last_checked_at->isToday());
    }

    public function test_new_domain_is_refused_when_the_limit_is_reached(): void
    {
        $license = License::factory()->forApp(activationLimit: 1)->create();
        $this->activate($license, 'smpn1.sch.id')->assertOk();

        $this->activate($license, 'sman2.sch.id')
            ->assertForbidden()
            ->assertJsonMissingPath('token')
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'smpn1.sch.id'));

        $this->assertSame(1, $license->activations()->count());
    }

    public function test_released_domain_frees_the_slot(): void
    {
        $license = License::factory()->forApp(activationLimit: 1)->create();
        LicenseActivation::factory()->released()->for($license)->create(['domain' => 'lama.sch.id']);

        $this->activate($license, 'baru.sch.id')->assertOk();

        $this->assertSame(['baru.sch.id'], $license->activeActivations()->pluck('domain')->all());
    }

    public function test_local_domains_do_not_use_a_slot(): void
    {
        $license = License::factory()->forApp(activationLimit: 1)->create();

        foreach (['localhost', '127.0.0.1', 'sekolah.test', 'app.localhost'] as $domain) {
            $this->activate($license, $domain)->assertOk();
        }
        $this->activate($license, 'smpn1.sch.id')->assertOk();

        $this->assertSame(['smpn1.sch.id'], $license->activations()->pluck('domain')->all());
    }

    public function test_unlimited_license_accepts_many_domains(): void
    {
        $license = License::factory()->forApp(activationLimit: null)->create();

        $this->activate($license, 'satu.sch.id')->assertOk();
        $this->activate($license, 'dua.sch.id')->assertOk();

        $this->assertSame(2, $license->activations()->count());
    }

    public function test_unknown_revoked_and_foreign_keys_get_the_same_refusal(): void
    {
        $revoked = License::factory()->forApp()->revoked()->create();
        $otherApp = License::factory()->forApp(appCode: 'rakit-kasir')->create();

        $responses = [
            $this->postJson('/api/license/activate', ['license_key' => 'AAAAA-BBBBB-CCCCC-DDDDD-EEEEE', 'domain' => 'smpn1.sch.id']),
            $this->activate($revoked, 'smpn1.sch.id'),
            $this->activate($otherApp, 'smpn1.sch.id'),
        ];

        foreach ($responses as $response) {
            $response->assertForbidden()->assertExactJson(['message' => LicenseActivationService::INVALID_KEY_MESSAGE]);
        }
        $this->assertSame(0, LicenseActivation::query()->count());
    }

    public function test_invalid_input_is_rejected_as_json(): void
    {
        $license = License::factory()->forApp()->create();

        $this->postJson('/api/license/activate', ['domain' => 'smpn1.sch.id'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('license_key');

        $this->activate($license, 'bukan domain!')
            ->assertUnprocessable()
            ->assertJsonPath('message', 'Domain website tidak valid.');
    }

    public function test_clients_without_json_accept_header_still_get_json(): void
    {
        $this->post('/api/license/activate', ['domain' => 'smpn1.sch.id'])
            ->assertUnprocessable()
            ->assertJsonStructure(['message', 'errors']);
    }

    public function test_activation_is_rate_limited_per_key(): void
    {
        $license = License::factory()->forApp()->create();

        for ($attempt = 0; $attempt < 10; $attempt++) {
            $this->activate($license, 'smpn1.sch.id')->assertOk();
        }

        $this->activate($license, 'smpn1.sch.id')
            ->assertTooManyRequests()
            ->assertJsonPath('message', fn (string $message) => str_contains($message, 'server lisensi'));
    }

    public function test_public_key_matches_the_signing_key(): void
    {
        $response = $this->get('/api/license/public-key')->assertOk();

        $this->assertSame($this->licensePublicKey(), $response->getContent());
    }

    private function activate(License $license, string $domain): TestResponse
    {
        return $this->postJson('/api/license/activate', [
            'license_key' => $license->key,
            'domain' => $domain,
            'app_url' => 'https://'.$domain,
            'app_code' => 'web-school',
        ]);
    }
}
