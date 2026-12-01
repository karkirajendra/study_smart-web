<?php

declare(strict_types=1);

namespace App\Console\Commands\StudySmart;

use App\Services\StudySmart\Content\CurriculumImporter;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class ImportCurriculum extends Command
{
    protected $signature = 'studysmart:import-curriculum {file : Path to the curriculum JSON} {--dry-run : Validate only}';

    protected $description = 'Validate and load reviewed curriculum content. Nothing is written if any check fails.';

    public function handle(CurriculumImporter $importer): int
    {
        $path = (string) $this->argument('file');
        if (! File::exists($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }
        $data = json_decode(File::get($path), true);
        if (! is_array($data)) {
            $this->error('The file is not valid JSON.');

            return self::FAILURE;
        }

        $result = $importer->import($data, (bool) $this->option('dry-run'));
        $this->line(json_encode($result['counts']));
        if ($result['errors'] !== []) {
            foreach ($result['errors'] as $e) {
                $this->error($e);
            }
            $this->error('Import stopped. Fix the errors above; nothing was written.');

            return self::FAILURE;
        }
        $this->info($result['applied'] ? 'Curriculum loaded.' : 'Validation passed (dry run, nothing written).');

        return self::SUCCESS;
    }
}
