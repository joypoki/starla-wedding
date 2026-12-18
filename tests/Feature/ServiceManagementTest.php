<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\Role;
use App\Models\Service;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ServiceManagementTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function createUser(string $roleSlug, array $overrides = []): User
    {
        return User::factory()->withRole($roleSlug)->create($overrides);
    }

    public function test_admin_can_create_edit_toggle_and_view_service(): void
    {
        Storage::fake('public');
        $admin = $this->createUser(Role::ADMIN);
        $image = UploadedFile::fake()->image('catering.jpg');

        $storeResp = $this->actingAs($admin)->post(route('services.store'), [
            'name'        => 'Catering Nusantara',
            'description' => 'Hidangan prasmanan tradisional dan modern.',
            'price'       => '25000000',
            'is_active'   => true,
            'image'       => $image,
        ]);
        $storeResp->assertRedirect(route('services.index'));

        $service = Service::where('name', 'Catering Nusantara')->firstOrFail();
        Storage::disk('public')->assertExists($service->image);

        // View index & show
        $this->actingAs($admin)->get(route('services.index'))->assertOk()->assertSee('Catering Nusantara');
        $this->actingAs($admin)->get(route('services.show', $service))->assertOk();
        $this->actingAs($admin)->get(route('services.edit', $service))->assertOk();

        // Update
        $this->actingAs($admin)->put(route('services.update', $service), [
            'name'        => 'Catering Nusantara VIP',
            'description' => 'Diperbarui.',
            'price'       => '30000000',
            'is_active'   => true,
        ])->assertRedirect(route('services.index'));

        $service->refresh();
        $this->assertEquals('Catering Nusantara VIP', $service->name);
        $this->assertEquals('30000000.00', $service->price);

        // Toggle status
        $this->actingAs($admin)->patch(route('services.toggle-status', $service))->assertRedirect(route('services.index'));
        $this->assertFalse($service->fresh()->is_active);
    }

    public function test_service_delete_respects_package_relation(): void
    {
        $admin   = $this->createUser(Role::ADMIN);
        $service = Service::create(['name' => 'MUA Pengantin', 'price' => 7500000, 'is_active' => true]);
        $package = Package::create(['name' => 'Paket MUA', 'slug' => 'paket-mua', 'price' => 20000000, 'status' => Package::STATUS_ACTIVE]);
        $package->services()->attach($service->id, ['quantity' => 1]);

        // Cannot delete while attached to an active/existing package
        $this->actingAs($admin)
            ->delete(route('services.destroy', $service))
            ->assertRedirect(route('services.index'))
            ->assertSessionHas('error');
        $this->assertNotSoftDeleted('services', ['id' => $service->id]);

        // Detach from package, then service can be soft-deleted safely
        $package->services()->detach($service->id);
        $this->actingAs($admin)
            ->delete(route('services.destroy', $service))
            ->assertRedirect(route('services.index'))
            ->assertSessionHas('status');
        $this->assertSoftDeleted('services', ['id' => $service->id]);
    }

    public function test_negative_service_price_is_rejected(): void
    {
        $admin = $this->createUser(Role::ADMIN);

        $this->actingAs($admin)->post(route('services.store'), [
            'name'  => 'Invalid Price Service',
            'price' => -500,
        ])->assertSessionHasErrors('price');

        $this->assertDatabaseMissing('services', ['name' => 'Invalid Price Service']);
    }

    public function test_customer_cannot_access_service_crud(): void
    {
        $customer = $this->createUser(Role::CUSTOMER);
        $service  = Service::create(['name' => 'Dekorasi', 'price' => 10000000, 'is_active' => true]);

        $this->actingAs($customer)->get(route('services.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('services.create'))->assertForbidden();
        $this->actingAs($customer)->post(route('services.store'), ['name' => 'Hack', 'price' => 1000])->assertForbidden();
        $this->actingAs($customer)->get(route('services.show', $service))->assertForbidden();
        $this->actingAs($customer)->get(route('services.edit', $service))->assertForbidden();
        $this->actingAs($customer)->put(route('services.update', $service), ['name' => 'Hack', 'price' => 1000])->assertForbidden();
        $this->actingAs($customer)->patch(route('services.toggle-status', $service))->assertForbidden();
        $this->actingAs($customer)->delete(route('services.destroy', $service))->assertForbidden();
    }

    public function test_wedding_planner_can_view_services_readonly_but_cannot_modify(): void
    {
        $planner = $this->createUser(Role::WEDDING_PLANNER);
        $service = Service::create(['name' => 'Videografi', 'price' => 9000000, 'is_active' => true]);

        $this->actingAs($planner)->get(route('services.index'))->assertOk()->assertSee('Videografi');
        $this->actingAs($planner)->get(route('services.show', $service))->assertOk();

        $this->actingAs($planner)->get(route('services.create'))->assertForbidden();
        $this->actingAs($planner)->post(route('services.store'), ['name' => 'Hack', 'price' => 1000])->assertForbidden();
        $this->actingAs($planner)->get(route('services.edit', $service))->assertForbidden();
        $this->actingAs($planner)->put(route('services.update', $service), ['name' => 'Hack', 'price' => 1000])->assertForbidden();
        $this->actingAs($planner)->patch(route('services.toggle-status', $service))->assertForbidden();
        $this->actingAs($planner)->delete(route('services.destroy', $service))->assertForbidden();
    }
}
