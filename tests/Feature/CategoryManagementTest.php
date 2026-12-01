<?php

namespace Tests\Feature;

use App\Enums\CategoryType;
use App\Models\Category;
use App\Models\User;
use App\Support\DefaultCategoryProvisioner;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_users_can_create_income_and_expense_categories(): void
    {
        $user = User::factory()->create();

        foreach (CategoryType::cases() as $type) {
            $this->actingAs($user)->post(route('categories.store'), [
                'name' => $type->label(),
                'category_type' => $type->value,
                'color' => null,
                'icon' => null,
                'parent_id' => null,
            ])->assertRedirect(route('categories.index'));
        }

        $this->assertDatabaseHas('categories', ['user_id' => $user->id, 'name' => 'Venit', 'category_type' => 'income']);
        $this->assertDatabaseHas('categories', ['user_id' => $user->id, 'name' => 'Cheltuială', 'category_type' => 'expense']);
    }

    public function test_user_can_create_a_subcategory_with_same_owner_and_type(): void
    {
        $user = User::factory()->create();
        $parent = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Cafea',
            'category_type' => 'expense',
            'parent_id' => $parent->id,
            'color' => '#123ABC',
            'icon' => 'coffee-cup',
        ])->assertRedirect(route('categories.index'));

        $child = $user->categories()->where('name', 'Cafea')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertTrue($child->parent->is($parent));
        $this->assertTrue($parent->children->contains('id', $child->id));
    }

    public function test_categories_and_parent_options_are_isolated_by_user(): void
    {
        $owner = User::factory()->create();
        $otherUser = User::factory()->create();
        $privateCategory = Category::factory()->for($otherUser)->create(['name' => 'Privată']);

        $this->actingAs($owner)->get(route('categories.index'))->assertOk()->assertDontSee('Privată');
        $this->get(route('categories.edit', $privateCategory))->assertNotFound();
        $this->put(route('categories.update', $privateCategory), ['name' => 'Modificată'])->assertForbidden();
        $this->assertSame('Privată', $privateCategory->fresh()->name);
        $this->post(route('categories.store'), [
            'name' => 'Copil invalid',
            'category_type' => 'expense',
            'parent_id' => $privateCategory->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_parent_must_have_same_category_type(): void
    {
        $user = User::factory()->create();
        $incomeParent = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Copil cheltuială',
            'category_type' => 'expense',
            'parent_id' => $incomeParent->id,
        ])->assertSessionHasErrors('parent_id');
    }

    public function test_updated_parent_must_belong_to_the_user_and_have_the_same_type(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $category = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $foreignParent = Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]);
        $incomeParent = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);

        $this->actingAs($user)->put(route('categories.update', $category), [
            'name' => $category->name,
            'parent_id' => $foreignParent->id,
        ])->assertSessionHasErrors('parent_id');

        $this->put(route('categories.update', $category), [
            'name' => $category->name,
            'parent_id' => $incomeParent->id,
        ])->assertSessionHasErrors('parent_id');

        $this->assertNull($category->fresh()->parent_id);
    }

    public function test_eloquent_saves_cannot_create_self_parenting_or_circular_hierarchies(): void
    {
        $user = User::factory()->create();
        $first = Category::factory()->for($user)->create(['category_type' => CategoryType::Expense]);
        $second = Category::factory()->for($user)->create([
            'category_type' => CategoryType::Expense,
            'parent_id' => $first->id,
        ]);

        try {
            $first->update(['parent_id' => $first->id]);
            $this->fail('A category cannot be its own parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        try {
            $first->update(['parent_id' => $second->id]);
            $this->fail('A category cannot be moved below its descendant.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertNull($first->fresh()->parent_id);
        $this->assertSame($first->id, $second->fresh()->parent_id);
    }

    public function test_eloquent_creation_rejects_a_parent_owned_by_another_user(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $foreignParent = Category::factory()->for($otherUser)->create(['category_type' => CategoryType::Expense]);

        try {
            Category::query()->create([
                'user_id' => $user->id,
                'name' => 'Invalid child',
                'category_type' => CategoryType::Expense,
                'parent_id' => $foreignParent->id,
            ]);
            $this->fail('A category cannot use another user’s parent.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('parent_id', $exception->errors());
        }

        $this->assertDatabaseMissing('categories', ['user_id' => $user->id, 'name' => 'Invalid child']);
    }

    public function test_categories_cannot_be_their_own_parent_or_create_a_cycle(): void
    {
        $user = User::factory()->create();
        $first = Category::factory()->for($user)->create(['name' => 'A', 'category_type' => CategoryType::Expense]);
        $second = Category::factory()->for($user)->create(['name' => 'B', 'category_type' => CategoryType::Expense, 'parent_id' => $first->id]);
        $third = Category::factory()->for($user)->create(['name' => 'C', 'category_type' => CategoryType::Expense, 'parent_id' => $second->id]);

        $this->actingAs($user)->put(route('categories.update', $first), ['name' => 'A', 'parent_id' => $first->id])->assertSessionHasErrors('parent_id');
        $this->put(route('categories.update', $first), ['name' => 'A', 'parent_id' => $third->id])->assertSessionHasErrors('parent_id');
        $this->assertNull($first->fresh()->parent_id);
    }

    public function test_category_type_color_and_icon_are_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('categories.store'), [
            'name' => 'Invalidă',
            'category_type' => 'transfer',
            'color' => 'blue',
            'icon' => '<script>',
        ])->assertSessionHasErrors(['category_type', 'color', 'icon']);
    }

    public function test_new_users_receive_individual_default_categories_and_provisioning_is_idempotent(): void
    {
        $firstUser = User::factory()->create();
        $secondUser = User::factory()->create();
        $firstDefaults = $firstUser->categories()->where('is_default', true)->get();
        $secondDefaults = $secondUser->categories()->where('is_default', true)->get();

        $this->assertGreaterThan(0, $firstDefaults->count());
        $this->assertSame($firstDefaults->count(), $secondDefaults->count());
        $countBefore = $firstDefaults->count();
        app(DefaultCategoryProvisioner::class)->provisionFor($firstUser);
        $this->assertSame($countBefore, $firstUser->categories()->where('is_default', true)->count());
        $this->assertNotSame($firstDefaults->modelKeys(), $secondDefaults->modelKeys());
    }

    public function test_command_backfills_existing_users_and_is_safe_to_rerun(): void
    {
        $user = User::withoutEvents(fn (): User => User::factory()->create());

        $this->artisan('categories:ensure-defaults')->assertSuccessful();
        $count = $user->categories()->count();
        $this->artisan('categories:ensure-defaults')->assertSuccessful();

        $this->assertSame($count, $user->categories()->count());
    }

    public function test_database_composite_parent_foreign_key_enforces_owner_and_type(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $parent = Category::factory()->for($owner)->create(['category_type' => CategoryType::Expense]);

        $this->expectException(QueryException::class);
        DB::table('categories')->insert([
            'user_id' => $other->id,
            'parent_id' => $parent->id,
            'name' => 'Invalid child',
            'category_type' => 'expense',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_composite_parent_foreign_key_rejects_a_different_type(): void
    {
        $user = User::factory()->create();
        $parent = Category::factory()->for($user)->create(['category_type' => CategoryType::Income]);

        $this->expectException(QueryException::class);
        DB::table('categories')->insert([
            'user_id' => $user->id,
            'parent_id' => $parent->id,
            'name' => 'Invalid child',
            'category_type' => 'expense',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_categories_with_children_cannot_be_physically_deleted(): void
    {
        $user = User::factory()->create();
        $parent = Category::factory()->for($user)->create();
        Category::factory()->for($user)->create(['parent_id' => $parent->id]);

        try {
            $parent->delete();
            $this->fail('A category with dependent records must be restricted from deletion.');
        } catch (QueryException) {
            $this->assertModelExists($parent->fresh());
        }

        $this->assertSame([], collect(app('router')->getRoutes())->filter(fn ($route): bool => in_array('DELETE', $route->methods(), true) && str_starts_with($route->uri(), 'categories'))->all());
    }

    public function test_categories_schema_has_composite_keys_and_migration_rolls_back(): void
    {
        $indexes = Schema::getIndexes('categories');
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['id', 'user_id', 'category_type']));
        $this->assertTrue(collect($indexes)->contains(fn (array $index): bool => $index['unique'] && $index['columns'] === ['user_id', 'default_key']));

        $migration = require database_path('migrations/2026_11_30_093945_create_categories_table.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('categories'));
        $migration->up();
        $this->assertTrue(Schema::hasColumns('categories', ['user_id', 'parent_id', 'category_type', 'color', 'icon', 'is_default', 'default_key']));
    }
}
