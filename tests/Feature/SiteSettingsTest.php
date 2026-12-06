<?php

namespace Tests\Feature;

use App\Models\Backup;
use App\Models\Domain;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Couvre la page de configuration du site (voir Admin\SiteSettingsController) :
 * renommage de l'application (voir App\Services\SiteSettingsService), et
 * sauvegarde/historique des donnees (voir App\Services\BackupService). La
 * configuration SMTP elle-meme reste couverte par les tests deja existants
 * pour App\Services\MailSettingsService (seule la route a change).
 */
class SiteSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_can_view_the_site_settings_page(): void
    {
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('admin.parametres.edit'))->assertForbidden();
    }

    public function test_admin_can_rename_the_site_and_it_takes_effect_immediately(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->put(route('admin.parametres.general.update'), [
            'site_name' => 'HENALLUX Event',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('site_settings', ['site_name' => 'HENALLUX Event']);
        $this->assertSame('HENALLUX Event', config('app.name'));
    }

    public function test_clearing_the_site_name_falls_back_to_the_server_default(): void
    {
        $admin = User::factory()->admin()->create();
        $defaultName = config('app.name');

        $this->actingAs($admin)->put(route('admin.parametres.general.update'), ['site_name' => 'Un nom temporaire']);
        $this->assertSame('Un nom temporaire', config('app.name'));

        $this->actingAs($admin)->put(route('admin.parametres.general.update'), ['site_name' => '']);

        $this->assertDatabaseHas('site_settings', ['site_name' => null]);
        $this->assertSame($defaultName, config('app.name'));
    }

    public function test_only_an_admin_can_trigger_a_backup(): void
    {
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->post(route('admin.parametres.backups.store'))->assertForbidden();
    }

    public function test_admin_can_create_a_backup_containing_business_data_but_not_technical_tables(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        Domain::create(['name' => 'Technique']);

        $response = $this->actingAs($admin)->post(route('admin.parametres.backups.store'));

        $response->assertRedirect();
        $this->assertDatabaseCount('backups', 1);

        $backup = Backup::first();
        $this->assertSame($admin->id, $backup->created_by);
        $this->assertGreaterThan(0, $backup->tables_count);
        $this->assertGreaterThanOrEqual(2, $backup->rows_count); // au moins l'admin + le domaine

        Storage::disk('local')->assertExists($backup->path);

        $dump = json_decode(Storage::disk('local')->get($backup->path), true);
        $this->assertArrayHasKey('domains', $dump['tables']);
        $this->assertArrayHasKey('users', $dump['tables']);
        $this->assertArrayNotHasKey('sessions', $dump['tables']);
        $this->assertArrayNotHasKey('backups', $dump['tables']);
        $this->assertSame('Technique', $dump['tables']['domains'][0]['name']);
    }

    public function test_admin_can_download_and_delete_a_backup(): void
    {
        Storage::fake('local');

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post(route('admin.parametres.backups.store'));
        $backup = Backup::first();

        $this->actingAs($admin)->get(route('admin.parametres.backups.download', $backup))->assertOk();

        $this->actingAs($admin)->delete(route('admin.parametres.backups.destroy', $backup));

        $this->assertDatabaseCount('backups', 0);
        Storage::disk('local')->assertMissing($backup->path);
    }
}
