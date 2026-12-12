<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\License;
use App\Models\LicenseActivation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LicenseActivationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_customer_sees_active_domains_of_app_licenses(): void
    {
        $license = License::factory()->forApp()->create();
        LicenseActivation::factory()->for($license)->create(['reported_domain' => 'www.smpn1.sch.id']);
        LicenseActivation::factory()->released()->for($license)->create();

        $this->actingAs($license->user)
            ->get('/akun')
            ->assertInertia(fn ($page) => $page
                ->component('Account/Dashboard')
                ->where('licenses.0.edition', 'Pro')
                ->has('licenses.0.activations', 1)
                ->where('licenses.0.activations.0.domain', 'www.smpn1.sch.id'));
    }

    public function test_customer_can_release_a_domain_once_per_cooldown(): void
    {
        $this->freezeSecond();
        $license = License::factory()->forApp(activationLimit: 2)->create();
        [$first, $second] = LicenseActivation::factory()->count(2)->for($license)->create();

        $this->actingAs($license->user)
            ->post($this->releaseUrl($license, $first))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertNotNull($first->fresh()->released_at);
        $this->assertSame($license->user_id, $first->fresh()->released_by);
        $this->assertSame('license.activation_released', AuditLog::sole()->action);

        $this->actingAs($license->user)
            ->post($this->releaseUrl($license, $second))
            ->assertSessionHasErrors('activation');
        $this->assertNull($second->fresh()->released_at);

        $this->travel(31)->days();
        $this->actingAs($license->user)
            ->post($this->releaseUrl($license, $second))
            ->assertSessionHasNoErrors();
        $this->assertNotNull($second->fresh()->released_at);
    }

    public function test_customer_cannot_release_someone_elses_domain(): void
    {
        $activation = LicenseActivation::factory()->create();
        $otherLicense = License::factory()->forApp()->create();

        $this->actingAs(User::factory()->create())
            ->post($this->releaseUrl($activation->license, $activation))
            ->assertNotFound();

        // Aktivasi milik lisensi lain lewat URL lisensi sendiri juga ditolak.
        $this->actingAs($otherLicense->user)
            ->post($this->releaseUrl($otherLicense, $activation))
            ->assertNotFound();

        $this->assertNull($activation->fresh()->released_at);
    }

    public function test_admin_can_release_domains_without_cooldown_and_editor_cannot(): void
    {
        $license = License::factory()->forApp(activationLimit: 2)->create();
        [$first, $second] = LicenseActivation::factory()->count(2)->for($license)->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs(User::factory()->editor()->create())
            ->post("/admin/licenses/{$license->id}/activations/{$first->id}/release")
            ->assertForbidden();

        $this->actingAs($admin)
            ->get('/admin/licenses')
            ->assertInertia(fn ($page) => $page->has('licenses.data.0.activations', 2));

        foreach ([$first, $second] as $activation) {
            $this->actingAs($admin)
                ->post("/admin/licenses/{$license->id}/activations/{$activation->id}/release")
                ->assertSessionHasNoErrors();
        }

        $this->assertSame(0, $license->activeActivations()->count());
        $this->assertSame(2, AuditLog::query()->where('action', 'license.activation_released')->where('user_id', $admin->id)->count());
    }

    private function releaseUrl(License $license, LicenseActivation $activation): string
    {
        return "/akun/lisensi/{$license->id}/aktivasi/{$activation->id}/lepas";
    }
}
