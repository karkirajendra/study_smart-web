<?php

declare(strict_types=1);

namespace App\Services\StudySmart\Content;

use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\Resource;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use App\StudySmart\Algorithms\CyclicPrerequisiteException;
use App\StudySmart\Algorithms\PrerequisiteGraph;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Loads reviewed curriculum content from a JSON file. The whole file is validated first; nothing is written
 * unless every check passes. Re-running the import updates existing items (matched by subject slug and topic title).
 */
final class CurriculumImporter
{
    /** @return array{errors: list<string>, counts: array<string, int>} */
    public function validate(array $data): array
    {
        $errors = [];
        $counts = ['subjects' => 0, 'topics' => 0, 'questions' => 0, 'flashcards' => 0, 'resources' => 0];

        foreach (($data['subjects'] ?? []) as $si => $subject) {
            $counts['subjects']++;
            $where = "subjects[{$si}]";
            if (empty($subject['slug']) || empty($subject['name'])) {
                $errors[] = "{$where}: slug and name are required.";
            }
            $titles = [];
            foreach (($subject['topics'] ?? []) as $ti => $topic) {
                $counts['topics']++;
                $t = "{$where}.topics[{$ti}]";
                if (empty($topic['title'])) {
                    $errors[] = "{$t}: title is required.";
                    continue;
                }
                if (isset($titles[$topic['title']])) {
                    $errors[] = "{$t}: duplicate title '{$topic['title']}'.";
                }
                $titles[$topic['title']] = true;
                $minutes = $topic['estimated_minutes'] ?? null;
                if (! is_int($minutes) || $minutes < 1 || $minutes > 600) {
                    $errors[] = "{$t}: estimated_minutes must be a whole number from 1 to 600.";
                }
                foreach (($topic['prerequisites'] ?? []) as $p) {
                    if (! in_array($p, array_column($subject['topics'], 'title'), true)) {
                        $errors[] = "{$t}: prerequisite '{$p}' is not a topic in this subject.";
                    }
                    if ($p === $topic['title']) {
                        $errors[] = "{$t}: a topic cannot be its own prerequisite.";
                    }
                }
                foreach (($topic['questions'] ?? []) as $qi => $q) {
                    $counts['questions']++;
                    $options = $q['options'] ?? [];
                    if (! is_array($options) || count($options) < 2 || ($q['correct_option'] ?? -1) < 0 || ($q['correct_option'] ?? 0) >= count($options)) {
                        $errors[] = "{$t}.questions[{$qi}]: needs at least two options and a valid correct_option.";
                    }
                }
                $counts['flashcards'] += count($topic['flashcards'] ?? []);
                $counts['resources'] += count($topic['resources'] ?? []);
            }
            try {
                $names = array_column($subject['topics'] ?? [], 'title');
                $edges = [];
                $ids = array_flip($names);
                foreach (($subject['topics'] ?? []) as $topic) {
                    foreach (($topic['prerequisites'] ?? []) as $p) {
                        if (isset($ids[$p], $ids[$topic['title']])) {
                            $edges[] = [$ids[$p], $ids[$topic['title']]];
                        }
                    }
                }
                PrerequisiteGraph::topologicalOrder(array_values($ids), $edges);
            } catch (CyclicPrerequisiteException $e) {
                $errors[] = "{$where}: {$e->getMessage()}";
            } catch (InvalidArgumentException $e) {
                $errors[] = "{$where}: {$e->getMessage()}";
            }
        }

        return ['errors' => $errors, 'counts' => $counts];
    }

    /** @return array{errors: list<string>, counts: array<string, int>, applied: bool} */
    public function import(array $data, bool $dryRun = false): array
    {
        $result = $this->validate($data);
        if ($result['errors'] !== [] || $dryRun) {
            return $result + ['applied' => false];
        }

        DB::transaction(function () use ($data) {
            foreach ($data['subjects'] as $sub) {
                $subject = Subject::query()->updateOrCreate(['slug' => $sub['slug']], [
                    'name' => $sub['name'], 'description' => $sub['description'] ?? null, 'is_published' => (bool) ($sub['is_published'] ?? true),
                ]);
                $topicIds = [];
                foreach ($sub['topics'] as $i => $t) {
                    $topic = Topic::query()->updateOrCreate(['subject_id' => $subject->id, 'title' => $t['title']], [
                        'description' => $t['description'] ?? null,
                        'keywords' => $t['keywords'] ?? null,
                        'estimated_minutes' => (int) $t['estimated_minutes'],
                        'importance' => (int) ($t['importance'] ?? 50),
                        'is_published' => (bool) ($t['is_published'] ?? true),
                        'sort_order' => $i + 1,
                    ]);
                    $topicIds[$t['title']] = $topic->id;
                    foreach (($t['questions'] ?? []) as $q) {
                        Question::query()->updateOrCreate(['topic_id' => $topic->id, 'question' => $q['question']], [
                            'options' => array_values($q['options']), 'correct_option' => (int) $q['correct_option'], 'is_published' => true,
                        ]);
                    }
                    foreach (($t['flashcards'] ?? []) as $f) {
                        Flashcard::query()->updateOrCreate(['topic_id' => $topic->id, 'prompt' => $f['prompt']], ['answer' => $f['answer'], 'is_published' => true]);
                    }
                    foreach (($t['resources'] ?? []) as $r) {
                        Resource::query()->updateOrCreate(['topic_id' => $topic->id, 'title' => $r['title']], [
                            'description' => $r['description'] ?? null, 'tags' => $r['tags'] ?? null, 'type' => $r['type'] ?? 'notes',
                            'location' => $r['location'] ?? null, 'licence' => $r['licence'] ?? null, 'is_published' => true,
                        ]);
                    }
                }
                DB::table('ss_topic_prerequisites')->whereIn('topic_id', array_values($topicIds))->delete();
                foreach ($sub['topics'] as $t) {
                    foreach (($t['prerequisites'] ?? []) as $p) {
                        DB::table('ss_topic_prerequisites')->insertOrIgnore([
                            'topic_id' => $topicIds[$t['title']], 'prerequisite_topic_id' => $topicIds[$p],
                        ]);
                    }
                }
            }
        });

        return $result + ['applied' => true];
    }
}
