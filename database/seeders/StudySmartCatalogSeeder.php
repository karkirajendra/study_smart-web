<?php

namespace Database\Seeders;

use App\Models\StudySmart\Flashcard;
use App\Models\StudySmart\Question;
use App\Models\StudySmart\Resource;
use App\Models\StudySmart\Subject;
use App\Models\StudySmart\Topic;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** A small demo catalogue (one subject, prerequisite chain, questions, cards, resources) and the v1.0 configuration. */
class StudySmartCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $subject = Subject::query()->updateOrCreate(['slug' => 'data-structures'], [
            'name' => 'Data Structures', 'description' => 'Core structures and their operations.', 'is_published' => true,
        ]);

        $arrays = $this->topic($subject, 'Arrays', 60, 80, 'array index contiguous memory', 1);
        $lists = $this->topic($subject, 'Linked Lists', 45, 70, 'linked list pointer node', 2);
        $trees = $this->topic($subject, 'Trees', 50, 60, 'binary tree traversal node', 3);

        DB::table('ss_topic_prerequisites')->upsert([
            ['topic_id' => $lists->id, 'prerequisite_topic_id' => $arrays->id],
            ['topic_id' => $trees->id, 'prerequisite_topic_id' => $lists->id],
        ], ['topic_id', 'prerequisite_topic_id']);

        foreach ([
            [$arrays, 'What is the time to access an array element by index?', ['O(1)', 'O(n)', 'O(log n)'], 0],
            [$lists, 'What does each node of a singly linked list store?', ['Only a value', 'A value and a next pointer', 'Two indexes'], 1],
            [$trees, 'Which traversal visits the left subtree, then the node, then the right subtree?', ['Pre-order', 'In-order', 'Post-order'], 1],
        ] as [$topic, $text, $options, $correct]) {
            Question::query()->updateOrCreate(['topic_id' => $topic->id, 'question' => $text], [
                'options' => $options, 'correct_option' => $correct, 'is_published' => true,
            ]);
        }

        Flashcard::query()->updateOrCreate(['topic_id' => $arrays->id, 'prompt' => 'Cost of inserting at the end of a full array?'], [
            'answer' => 'Usually O(n) because the array must be resized and copied.', 'is_published' => true,
        ]);

        Resource::query()->updateOrCreate(['topic_id' => $arrays->id, 'title' => 'Arrays overview notes'], [
            'description' => 'Indexing, memory layout and common operations.', 'tags' => 'array index memory',
            'type' => 'notes', 'licence' => 'Authored for StudySmart', 'is_published' => true,
        ]);

        DB::table('ss_algorithm_configs')->updateOrInsert(['version' => 'v1.0'], [
            'config' => json_encode([
                'mastery' => ['alpha' => 0.40, 'developing_threshold' => 60, 'mastered_threshold' => 80],
                'revision' => ['share' => 0.25, 'minutes_per_card' => 2],
            ]),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function topic(Subject $subject, string $title, int $minutes, int $importance, string $keywords, int $order): Topic
    {
        return Topic::query()->updateOrCreate(['subject_id' => $subject->id, 'title' => $title], [
            'estimated_minutes' => $minutes, 'importance' => $importance, 'keywords' => $keywords,
            'is_published' => true, 'sort_order' => $order,
        ]);
    }
}
