<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ItemStack;
use App\Models\User;
use App\Models\UserRole;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ItemCreationTest extends TestCase
{
    use RefreshDatabase;

    public function testCreateMultipleItems()
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $category = Category::factory()->create();
        $itemStack = ItemStack::factory()->create(['category_id' => $category->id, 'name' => 'Beamer']);

        $this->actingAs($admin)->get("/itemStacks/{$itemStack->id}/edit")->assertOk();

        $this->actingAs($admin)->post("/itemStacks/{$itemStack->id}/items", [
            'item_stack_id' => $itemStack->id, 'name' => 'Beamer', 'quantity' => 3, 'is_intact' => 'true',
        ])->assertSessionHasNoErrors();

        $this->assertEquals(['Beamer 1', 'Beamer 2', 'Beamer 3'], $itemStack->items()->orderBy('id')->pluck('name')->toArray());
        $this->assertEquals(3, $itemStack->intactItems()->count());

        // numbering continues
        $this->actingAs($admin)->post("/itemStacks/{$itemStack->id}/items", [
            'item_stack_id' => $itemStack->id, 'name' => '', 'quantity' => 2,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(['Beamer 4', 'Beamer 5'], $itemStack->items()->orderBy('id')->skip(3)->take(2)->pluck('name')->toArray());

        // single item keeps its name
        $this->actingAs($admin)->post("/itemStacks/{$itemStack->id}/items", [
            'item_stack_id' => $itemStack->id, 'name' => 'Ersatzbeamer', 'quantity' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertEquals(6, $itemStack->items()->count());
        $this->assertEquals('Ersatzbeamer', $itemStack->items()->orderByDesc('id')->first()->name);
    }

    public function testDownloadAllQrCodesAsZip()
    {
        $admin = User::factory()->create(['role' => UserRole::Admin->value]);
        $category = Category::factory()->create();
        $itemStack = ItemStack::factory()->create(['category_id' => $category->id, 'name' => 'Beamer']);
        foreach ([1, 2, 3] as $i) {
            $itemStack->items()->create(['name' => "Beamer $i", 'is_intact' => true]);
        }

        $response = $this->actingAs($admin)->get("/itemStacks/{$itemStack->id}/qr")->assertOk();
        $this->assertEquals('application/zip', $response->headers->get('Content-Type'));

        $zip = new \ZipArchive();
        $zip->open($response->baseResponse->getFile()->getPathname());
        $this->assertEquals(3, $zip->numFiles);
        $this->assertStringStartsWith('item-', $zip->getNameIndex(0));
        $zip->close();

        $this->actingAs(User::factory()->create())->get("/itemStacks/{$itemStack->id}/qr")->assertForbidden();
    }
}
