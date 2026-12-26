<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ItemStack;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemStackSetTest extends TestCase
{
    use RefreshDatabase;

    public function testIsSetCanBeToggledOnEditPage()
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $category = Category::factory()->create();
        $itemStack = ItemStack::factory()->create(['category_id' => $category->id, 'is_set' => false]);

        $this->actingAs($admin)->get("/itemStacks/{$itemStack->id}/edit")->assertOk()->assertSee('name="is_set"', false);

        $this->actingAs($admin)->patch("/itemStacks/{$itemStack->id}", [
            'name' => $itemStack->name, 'category_id' => $category->id, 'is_set' => 'true',
        ])->assertSessionHasNoErrors();
        $this->assertTrue($itemStack->fresh()->is_set);

        $this->actingAs($admin)->patch("/itemStacks/{$itemStack->id}", [
            'name' => $itemStack->name, 'category_id' => $category->id,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($itemStack->fresh()->is_set);
    }

    public function testSetsAreReservedAsAWhole()
    {
        $user = User::factory()->create();
        $category = Category::factory()->create(['is_organisation_required' => false]);
        $itemStack = ItemStack::factory()->create(['category_id' => $category->id, 'is_set' => true]);
        foreach ([1, 2, 3] as $i) {
            $itemStack->items()->create(['name' => "Box $i", 'is_intact' => true]);
        }

        $this->actingAs($user)->post('/reservation/add', ['item_stack_id' => $itemStack->id, 'quantity' => 1]);
        $reservationItemStack = $user->reservations()->first()->reservationItemStacks()->first();
        $this->assertEquals(3, $reservationItemStack->quantity);

        // decreasing removes the set
        $this->actingAs($user)->patchJson("/reservation/itemStacks/{$reservationItemStack->id}", ['quantity' => 2])->assertOk();
        $this->assertNull($reservationItemStack->fresh());
    }
}
