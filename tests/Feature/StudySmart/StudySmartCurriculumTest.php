<?php

declare(strict_types=1);

namespace Tests\Feature\StudySmart;

use App\Models\StudySmart\Topic;
use App\Services\StudySmart\Content\CurriculumImporter;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudySmartCurriculumTest extends TestCase
{
    use \Tests\Concerns\MigratesStudySmart;

    protected function setUp(): void
    {
        parent::setUp();
        $this->migrateStudySmart();
    }

    private function curriculum(array $topics): array
    {
        return ['subjects' => [['slug' => 'dsa', 'name' => 'DSA', 'topics' => $topics]]];
    }

    private function topic(string $title, array $extra = []): array
    {
        return array_merge(['title' => $title, 'estimated_minutes' => 45], $extra);
    }

    public function test_a_valid_file_loads_topics_prerequisites_questions_and_resources(): void
    {
        $result = app(CurriculumImporter::class)->import(json_decode(file_get_contents(base_path('database/curriculum/sample-dsa.json')), true));

        $this->assertSame([], $result['errors']);
        $this->assertTrue($result['applied']);
        $this->assertSame(2, Topic::query()->count());
        $this->assertDatabaseHas('ss_topic_prerequisites', ['topic_id' => Topic::query()->where('title', 'Linked Lists')->value('id')]);
        $this->assertDatabaseCount('ss_questions', 2);
    }

    public function test_a_prerequisite_cycle_stops_the_whole_import(): void
    {
        $data = $this->curriculum([
            $this->topic('A', ['prerequisites' => ['B']]),
            $this->topic('B', ['prerequisites' => ['A']]),
        ]);
        $result = app(CurriculumImporter::class)->import($data);

        $this->assertFalse($result['applied']);
        $this->assertNotEmpty($result['errors']);
        $this->assertDatabaseCount('ss_topics', 0);
    }

    public function test_bad_durations_unknown_prerequisites_and_wrong_answers_are_reported(): void
    {
        $data = $this->curriculum([
            $this->topic('A', ['estimated_minutes' => 0, 'prerequisites' => ['Nowhere']]),
            $this->topic('B', ['questions' => [['question' => 'Q', 'options' => ['x', 'y'], 'correct_option' => 5]]]),
        ]);
        $errors = app(CurriculumImporter::class)->validate($data)['errors'];

        $this->assertCount(3, $errors);
        $this->assertDatabaseCount('ss_topics', 0);
    }

    public function test_a_dry_run_writes_nothing_and_re_importing_updates_rather_than_duplicates(): void
    {
        $importer = app(CurriculumImporter::class);
        $data = $this->curriculum([$this->topic('Arrays')]);

        $dry = $importer->import($data, dryRun: true);
        $this->assertFalse($dry['applied']);
        $this->assertDatabaseCount('ss_topics', 0);

        $importer->import($data);
        $importer->import($data);
        $this->assertDatabaseCount('ss_topics', 1);
        $this->assertDatabaseCount('ss_subjects', 1);
        $this->assertSame(1, DB::table('ss_subjects')->count());
    }
}
