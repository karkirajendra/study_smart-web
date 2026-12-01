<?php

namespace Database\Seeders;

use App\Models\StudySmart\Permission;
use App\Models\StudySmart\Role;
use Illuminate\Database\Seeder;

/** Roles and their permissions. Student learns; content manager curates; admin does everything. */
class RoleSeeder extends Seeder
{
    /** @var array<string, string> */
    public const PERMISSIONS = [
        'studysmart.learn' => 'Use the study plan, assessments, flashcards and analytics',
        'studysmart.content.manage' => 'Create and edit subjects, topics, questions, resources, FAQs, pages and templates',
        'studysmart.settings.manage' => 'Change site settings and algorithm configuration versions',
        'studysmart.users.manage' => 'View students and change roles',
        'studysmart.audit.view' => 'Read the audit log',
    ];

    /** @var array<string, list<string>> */
    public const ROLES = [
        'student' => ['Student', ['studysmart.learn']],
        'content_manager' => ['Content manager', ['studysmart.learn', 'studysmart.content.manage']],
        'admin' => ['Administrator', ['studysmart.learn', 'studysmart.content.manage', 'studysmart.settings.manage', 'studysmart.users.manage', 'studysmart.audit.view']],
    ];

    public function run(): void
    {
        $permissionIds = [];
        foreach (self::PERMISSIONS as $key => $description) {
            $permissionIds[$key] = Permission::query()->updateOrCreate(['key' => $key], ['description' => $description])->id;
        }

        foreach (self::ROLES as $key => [$name, $permissions]) {
            $role = Role::query()->updateOrCreate(['key' => $key], ['name' => $name]);
            $role->permissions()->sync(array_map(fn (string $p) => $permissionIds[$p], $permissions));
        }
    }
}
