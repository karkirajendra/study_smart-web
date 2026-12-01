<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\User;
use Illuminate\Support\Facades\File;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudySmartEvaluationAdminTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
        File::ensureDirectoryExists(storage_path('app/evaluation'));
        File::put(storage_path('app/evaluation/evaluation-20990101-000001.json'), json_encode(['knapsack' => ['instances' => 3]]));
    }

    protected function tearDown(): void
    {
        File::delete(storage_path('app/evaluation/evaluation-20990101-000001.json'));
        parent::tearDown();
    }

    public function test_only_administrators_can_read_reports(): void
    {
        Sanctum::actingAs(User::query()->create(['name' => 'C', 'email' => 'c@example.test', 'password' => 'x', 'role' => 'content_manager']));
        $this->getJson('/api/v1/studysmart/admin/evaluation/reports')->assertForbidden();

        Sanctum::actingAs(User::query()->create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'x', 'role' => 'admin']));
        $names = collect($this->getJson('/api/v1/studysmart/admin/evaluation/reports')->assertOk()->json('data'))->pluck('name');
        $this->assertContains('evaluation-20990101-000001', $names->all());
        $this->getJson('/api/v1/studysmart/admin/evaluation/reports/evaluation-20990101-000001')->assertOk()
            ->assertJsonPath('results.knapsack.instances', 3);
    }

    public function test_report_names_are_validated_so_no_file_outside_the_folder_can_be_read(): void
    {
        Sanctum::actingAs(User::query()->create(['name' => 'A', 'email' => 'a@example.test', 'password' => 'x', 'role' => 'admin']));
        $this->getJson('/api/v1/studysmart/admin/evaluation/reports/..%2F.env')->assertNotFound();
        $this->getJson('/api/v1/studysmart/admin/evaluation/reports/evaluation-99999999-999999')->assertNotFound();
    }
}
