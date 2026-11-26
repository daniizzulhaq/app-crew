<?php

namespace Tests\Feature\System;

use App\Models\CompanySetting;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Activitylog\Models\Activity;
use Tests\Fixtures\Seeders\DatabaseSeeder;
use Tests\TestCase;

class SystemModuleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    protected function userOf(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_semua_halaman_system_bisa_dibuka_super_admin(): void
    {
        $admin = $this->userOf('admin@crewing.test');
        $role = Role::findByName('Staff Crewing');

        foreach ([
            route('dashboard'),
            route('profile.edit'),
            route('system.users.index'),
            route('system.users.create'),
            route('system.users.edit', $admin),
            route('system.roles.index'),
            route('system.roles.create'),
            route('system.roles.edit', $role),
            route('system.settings.edit'),
            route('system.activity-logs.index'),
        ] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }

    public function test_sidebar_menyesuaikan_permission_role(): void
    {
        $payroll = $this->userOf('payroll@crewing.test');

        $this->actingAs($payroll)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('payroll.payrolls.index').'"', false)
            ->assertSee('href="'.route('crew.crews.index').'"', false)
            ->assertDontSee('href="'.route('system.roles.index').'"', false)
            ->assertDontSee('href="'.route('travel.requests.index').'"', false);

        $this->actingAs($payroll)->get(route('system.users.index'))->assertForbidden();
    }

    public function test_kesehatan_sistem_hanya_untuk_pengguna_berizin(): void
    {
        $this->actingAs($this->userOf('admin@crewing.test'))->get(route('system.operations'))
            ->assertOk()->assertSee('Kesehatan Sistem')->assertSee('Belum terdeteksi');
        $this->actingAs($this->userOf('payroll@crewing.test'))->get(route('system.operations'))->assertForbidden();
        $this->actingAs($this->userOf('manager@crewing.test'))->get(route('crew.verification.index'))
            ->assertOk()->assertSee('Verifikasi Dokumen');
        $this->actingAs($this->userOf('crewing@crewing.test'))->get(route('crew.verification.index'))->assertForbidden();
    }

    public function test_dry_run_pengingat_tidak_mengirim_email_atau_mencatat_sukses_palsu(): void
    {
        Mail::fake();
        $this->artisan('crewing:expiry-reminder', ['--dry-run' => true])->assertSuccessful();
        Mail::assertNothingSent();
        $this->assertDatabaseCount('operation_runs', 0);
    }

    public function test_pengiriman_tanpa_penerima_dicatat_gagal(): void
    {
        Mail::fake();
        CompanySetting::current()->update(['notification_emails' => null]);
        $this->artisan('crewing:expiry-reminder')->assertFailed();
        Mail::assertNothingSent();
        $this->assertDatabaseHas('operation_runs', ['type' => 'expiry-reminder', 'status' => 'failed']);
    }

    public function test_manager_hanya_bisa_lihat_tidak_bisa_ubah(): void
    {
        $manager = $this->userOf('manager@crewing.test');

        $this->assertTrue($manager->can('assignments.approve'));
        $this->assertTrue($manager->can('payrolls.approve'));
        $this->assertFalse($manager->can('users.create'));

        $this->actingAs($manager)->get(route('system.users.index'))->assertOk();
        $this->actingAs($manager)->get(route('system.users.create'))->assertForbidden();
    }

    public function test_staff_crewing_tidak_punya_approve(): void
    {
        $crewing = $this->userOf('crewing@crewing.test');

        $this->assertTrue($crewing->can('crews.create'));
        $this->assertTrue($crewing->can('ranks.delete'));
        $this->assertFalse($crewing->can('assignments.approve'));
        $this->assertFalse($crewing->can('payrolls.view'));
    }

    public function test_crud_user_dan_tercatat_di_activity_log(): void
    {
        $admin = $this->userOf('admin@crewing.test');

        $this->actingAs($admin)->post(route('system.users.store'), [
            'name' => 'User Baru', 'email' => 'baru@crewing.test', 'role' => 'Staff Travel',
            'is_active' => 1, 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('system.users.index'));

        $user = $this->userOf('baru@crewing.test');
        $this->assertTrue($user->hasRole('Staff Travel'));
        $this->assertDatabaseHas('activity_log', [
            'log_name' => 'users', 'event' => 'created', 'subject_id' => $user->id, 'causer_id' => $admin->id,
        ]);

        $this->actingAs($admin)->put(route('system.users.update', $user), [
            'name' => 'User Diubah', 'email' => 'baru@crewing.test', 'role' => 'Manager', 'is_active' => 1,
        ])->assertRedirect();

        $user->refresh();
        $this->assertSame('User Diubah', $user->name);
        $this->assertTrue($user->hasRole('Manager'));

        $log = Activity::where('log_name', 'users')->where('description', 'diubah')->latest('id')->first();
        $this->assertSame('User Baru', $log->attribute_changes['old']['name']);

        $this->actingAs($admin)->get(route('system.activity-logs.show', $log))->assertOk()->assertSee('User Diubah');
        $this->actingAs($admin)->get(route('system.activity-logs.index', ['module' => 'users', 'user_id' => $admin->id]))
            ->assertOk()->assertSee('User Diubah');

        $this->actingAs($admin)->delete(route('system.users.destroy', $user))->assertRedirect();
        $this->assertModelMissing($user);
    }

    public function test_user_nonaktif_tidak_bisa_login_dan_sesi_diputus(): void
    {
        $admin = $this->userOf('admin@crewing.test');
        $travel = $this->userOf('travel@crewing.test');

        $this->actingAs($admin)->patch(route('system.users.toggle-active', $travel))->assertRedirect();
        $this->assertFalse($travel->refresh()->is_active);

        // Sesi aktif langsung diputus
        $this->actingAs($travel)->get(route('dashboard'))->assertRedirect(route('login'));

        auth()->logout();
        $this->post('/login', ['email' => 'travel@crewing.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_tidak_bisa_menonaktifkan_atau_menghapus_diri_sendiri(): void
    {
        $admin = $this->userOf('admin@crewing.test');

        $this->actingAs($admin)->patch(route('system.users.toggle-active', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('system.users.destroy', $admin))->assertSessionHas('error');
        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_atur_hak_akses_role_dan_log_perubahan(): void
    {
        $admin = $this->userOf('admin@crewing.test');
        $role = Role::findByName('Staff Travel');

        $this->actingAs($admin)->put(route('system.roles.update', $role), [
            'name' => 'Staff Travel',
            'description' => 'Travel',
            'permissions' => ['dashboard.view', 'tickets.view', 'vessels.view'],
        ])->assertRedirect(route('system.roles.index'));

        $role->refresh();
        $this->assertEqualsCanonicalizing(['dashboard.view', 'tickets.view', 'vessels.view'], $role->permissions->pluck('name')->all());
        $this->assertTrue($this->userOf('travel@crewing.test')->fresh()->can('vessels.view'));

        $log = Activity::where('log_name', 'roles')->where('description', 'hak akses diubah')->first();
        $this->assertContains('vessels.view', $log->properties['ditambahkan']);
    }

    public function test_role_custom_bisa_dibuat_dan_dihapus_role_bawaan_tidak(): void
    {
        $admin = $this->userOf('admin@crewing.test');

        $this->actingAs($admin)->post(route('system.roles.store'), [
            'name' => 'Auditor', 'permissions' => ['activity-logs.view'],
        ])->assertRedirect();
        $auditor = Role::findByName('Auditor');
        $this->assertTrue($auditor->hasPermissionTo('activity-logs.view'));

        $this->actingAs($admin)->post(route('system.roles.store'), [
            'name' => 'Ngawur', 'permissions' => ['tidak.ada'],
        ])->assertSessionHasErrors('permissions.0');

        $this->actingAs($admin)->delete(route('system.roles.destroy', $auditor))->assertRedirect();
        $this->assertModelMissing($auditor);

        $this->actingAs($admin)->delete(route('system.roles.destroy', Role::findByName('Manager')))->assertSessionHas('error');
        $this->assertNotNull(Role::where('name', 'Manager')->first());
    }

    public function test_update_company_settings_dengan_logo(): void
    {
        Storage::fake('public');
        $admin = $this->userOf('admin@crewing.test');

        $this->actingAs($admin)->put(route('system.settings.update'), [
            'company_name' => 'PT Uji Pelayaran',
            'notification_emails' => 'a@uji.test, b@uji.test',
            'reminder_days_critical' => 45,
            'reminder_days_warning' => 120,
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ])->assertRedirect(route('system.settings.edit'));

        $setting = CompanySetting::current();
        $this->assertSame('PT Uji Pelayaran', $setting->company_name);
        $this->assertSame(['a@uji.test', 'b@uji.test'], $setting->notification_email_list);
        $this->assertSame(45, $setting->reminder_days_critical);
        Storage::disk('public')->assertExists($setting->logo);
        $this->assertDatabaseHas('activity_log', ['log_name' => 'settings', 'event' => 'updated']);

        // Ambang peringatan harus > ambang kritis, email harus valid
        $this->actingAs($admin)->put(route('system.settings.update'), [
            'company_name' => 'PT Uji',
            'notification_emails' => 'bukan-email',
            'reminder_days_critical' => 90,
            'reminder_days_warning' => 30,
        ])->assertSessionHasErrors(['notification_emails', 'reminder_days_warning']);
    }

    public function test_registrasi_publik_dimatikan(): void
    {
        $this->get('/register')->assertNotFound();
    }
}
