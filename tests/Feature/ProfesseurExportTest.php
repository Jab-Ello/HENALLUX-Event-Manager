<?php

namespace Tests\Feature;

use App\Enums\WorkloadInputType;
use App\Models\Domain;
use App\Models\Event;
use App\Models\Section;
use App\Models\User;
use App\Services\RegistrationService;
use App\Support\Xlsx\SimpleXlsxReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Couvre l'export Excel de la liste des professeurs (voir
 * App\Services\ProfesseurExportService et
 * App\Support\Xlsx\SimpleXlsxWriter, generateur .xlsx maison sans dependance
 * externe -- meme logique que le lecteur utilise pour l'import, voir
 * App\Support\Xlsx\SimpleXlsxReader et App\Services\ProfesseurImportService).
 */
class ProfesseurExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_an_admin_can_export_professeurs(): void
    {
        $professeur = User::factory()->create();

        $this->actingAs($professeur)->get(route('admin.professeurs.export'))->assertForbidden();
    }

    public function test_admin_can_download_a_valid_excel_file_with_the_expected_columns(): void
    {
        $admin = User::factory()->admin()->create();

        $domain = Domain::create(['name' => 'Technique']);
        $section = Section::create(['name' => 'Robotique', 'domain_id' => $domain->id]);

        $professeur = User::factory()->create([
            'first_name' => 'Jean',
            'last_name' => 'Dupont',
            'email' => 'jean.dupont@henallux.be',
            'domain_id' => $domain->id,
            'section_id' => $section->id,
            'workload_input_type' => WorkloadInputType::Tenths,
            'workload_tenths' => 8,
        ]);

        $event = Event::factory()->create();
        app(RegistrationService::class)->registerByAdmin($professeur, $event);

        $response = $this->actingAs($admin)->get(route('admin.professeurs.export'));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $path = tempnam(sys_get_temp_dir(), 'xlsx_test_');
        file_put_contents($path, $response->streamedContent());

        $rows = (new SimpleXlsxReader())->read($path);
        unlink($path);

        $this->assertSame([
            'Nom', 'Prénom', 'Adresse e-mail', 'Domaine', 'Section',
            'Charge', 'Évènements restants à rejoindre', "Nombre d'évènements inscrits",
        ], $rows[0]);

        $row = collect($rows)->first(fn ($r) => ($r[2] ?? null) === 'jean.dupont@henallux.be');

        $this->assertNotNull($row);
        $this->assertSame('Dupont', $row[0]);
        $this->assertSame('Jean', $row[1]);
        $this->assertSame('Technique', $row[3]);
        $this->assertSame('Robotique', $row[4]);
        $this->assertSame('1', $row[7]); // 1 evenement inscrit
    }
}
