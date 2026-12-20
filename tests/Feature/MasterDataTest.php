<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Member;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_displays_master_data_dashboard(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Members')
            ->assertSee('Categories')
            ->assertSee('Products')
            ->assertSee('Users');
    }

    public function test_all_master_data_pages_render_and_include_modals(): void
    {
        $this->get(route('members.index'))
            ->assertOk()
            ->assertSee('Member List')
            ->assertSee('createMemberModal');

        $this->get(route('categories.index'))
            ->assertOk()
            ->assertSee('Category List')
            ->assertSee('createCategoryModal');

        $this->get(route('products.index'))
            ->assertOk()
            ->assertSee('Product List')
            ->assertSee('createProductModal');

        $this->get(route('users.index'))
            ->assertOk()
            ->assertSee('User List')
            ->assertSee('createUserModal');
    }

    public function test_product_crud_works(): void
    {
        Storage::fake('public');

        $image = UploadedFile::fake()->image('keyboard.jpg');

        $this->post(route('products.store'), [
            'name' => 'Mechanical Keyboard',
            'description' => 'RGB backlit mechanical keyboard',
            'price' => 450000,
            'stock' => 15,
            'image' => $image,
        ])->assertRedirect(route('products.index'));

        $product = Product::where('name', 'Mechanical Keyboard')->firstOrFail();
        $this->assertSame(450000, (int) $product->price);
        $this->assertSame(15, (int) $product->stock);
        Storage::disk('public')->assertExists($product->image);

        $this->get(route('products.api'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Mechanical Keyboard']);

        $this->get(route('products.edit', $product))
            ->assertOk()
            ->assertSee('Mechanical Keyboard');

        $this->put(route('products.update', $product), [
            'name' => 'Mechanical Keyboard Pro',
            'description' => 'Updated description',
            'price' => 550000,
            'stock' => 20,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'name' => 'Mechanical Keyboard Pro',
            'price' => 550000,
            'stock' => 20,
        ]);

        $this->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('public')->assertMissing($product->image);
    }

    public function test_product_store_works_without_image(): void
    {
        $this->post(route('products.store'), [
            'name' => 'Kabel USB-C',
            'price' => 25000,
            'stock' => 40,
        ])->assertRedirect(route('products.index'));

        $this->assertDatabaseHas('products', [
            'name' => 'Kabel USB-C',
            'image' => 'default-150x150.png',
        ]);
    }

    public function test_member_crud_works(): void
    {
        $this->post(route('members.store'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'phone' => '081234567890',
            'address' => 'Jl. Merdeka No. 10',
            'points' => 120,
            'status' => 'active',
        ])->assertRedirect(route('members.index'));

        $member = Member::where('email', 'budi@example.com')->firstOrFail();

        $this->get(route('members.api'))
            ->assertOk()
            ->assertJsonFragment(['name' => 'Budi Santoso']);

        $this->get(route('members.edit', $member))
            ->assertOk()
            ->assertSee('Budi Santoso');

        $this->put(route('members.update', $member), [
            'name' => 'Budi Santoso Updated',
            'email' => 'budi@example.com',
            'phone' => '089876543210',
            'address' => 'Jl. Sudirman No. 5',
            'points' => 200,
            'status' => 'inactive',
        ])->assertRedirect(route('members.index'));

        $this->assertDatabaseHas('members', [
            'id' => $member->id,
            'name' => 'Budi Santoso Updated',
            'points' => 200,
            'status' => 'inactive',
        ]);

        $this->delete(route('members.destroy', $member))
            ->assertRedirect(route('members.index'));

        $this->assertDatabaseMissing('members', ['id' => $member->id]);
    }

    public function test_category_crud_works(): void
    {
        $this->post(route('categories.store'), [
            'name' => 'Minuman Dingin',
            'description' => 'Aneka minuman kemasan dingin',
        ])->assertRedirect(route('categories.index'));

        $category = Category::where('slug', 'minuman-dingin')->firstOrFail();

        $this->get(route('categories.api'))
            ->assertOk()
            ->assertJsonFragment(['slug' => 'minuman-dingin']);

        $this->get(route('categories.edit', $category))
            ->assertOk()
            ->assertSee('Minuman Dingin');

        $this->put(route('categories.update', $category), [
            'name' => 'Minuman Segar',
            'description' => 'Minuman segar dan dingin',
        ])->assertRedirect(route('categories.index'));

        $this->assertDatabaseHas('categories', [
            'id' => $category->id,
            'name' => 'Minuman Segar',
            'slug' => 'minuman-segar',
        ]);

        $this->delete(route('categories.destroy', $category))
            ->assertRedirect(route('categories.index'));

        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_user_crud_works_and_hides_password_in_api(): void
    {
        $this->post(route('users.store'), [
            'name' => 'Siti Aminah',
            'email' => 'siti@ziemarket.test',
            'role' => 'cashier',
            'password' => 'secret1234',
            'password_confirmation' => 'secret1234',
        ])->assertRedirect(route('users.index'));

        $user = User::where('email', 'siti@ziemarket.test')->firstOrFail();
        $this->assertTrue(Hash::check('secret1234', $user->password));

        $apiResponse = $this->get(route('users.api'))
            ->assertOk()
            ->assertJsonFragment(['email' => 'siti@ziemarket.test']);

        $apiPayload = $apiResponse->json();
        $this->assertArrayNotHasKey('password', $apiPayload[0]);

        $this->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('Siti Aminah');

        $this->put(route('users.update', $user), [
            'name' => 'Siti Aminah Updated',
            'email' => 'siti@ziemarket.test',
            'role' => 'admin',
        ])->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Siti Aminah Updated', $user->name);
        $this->assertSame('admin', $user->role);
        $this->assertTrue(Hash::check('secret1234', $user->password));

        $this->delete(route('users.destroy', $user))
            ->assertRedirect(route('users.index'));

        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
