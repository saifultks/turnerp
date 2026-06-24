<?php

use App\Livewire\Products\ProductForm;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\User;
use App\Support\Roles;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(RolePermissionSeeder::class);
    $this->company = Company::factory()->create();
    $this->user = User::factory()->create(['company_id' => $this->company->id]);
    $this->user->assignRole(Roles::SUPER_ADMIN);
    $this->actingAs($this->user);
});

it('creates a product with variants, category and brand', function () {
    Livewire::test(ProductForm::class)
        ->set('name', 'Polo Shirt')
        ->set('sku', 'POLO-1')
        ->set('category', 'Shirts')
        ->set('brand', 'DTEX')
        ->set('cost_price', '500')
        ->set('selling_price', '900')
        ->set('variants', [
            ['id' => null, 'color' => 'Black', 'size' => 'M', 'sku' => 'POLO-1-BM', 'barcode' => '', 'price' => ''],
            ['id' => null, 'color' => 'Black', 'size' => 'L', 'sku' => 'POLO-1-BL', 'barcode' => '', 'price' => '950'],
        ])
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('products.index'));

    $product = Product::with('variants')->first();
    expect($product->name)->toBe('Polo Shirt')
        ->and($product->category->name)->toBe('Shirts')
        ->and($product->brand->name)->toBe('DTEX')
        ->and($product->variants)->toHaveCount(2)
        ->and((float) $product->variants->firstWhere('size', 'L')->price)->toBe(950.0);

    expect(Category::count())->toBe(1)->and(Brand::count())->toBe(1);
});

it('reuses an existing category instead of duplicating', function () {
    Category::create(['name' => 'Shirts']);

    Livewire::test(ProductForm::class)
        ->set('name', 'Oxford Shirt')
        ->set('category', 'Shirts')
        ->set('selling_price', '1200')
        ->set('variants', [['id' => null, 'color' => 'Blue', 'size' => 'M', 'sku' => '', 'barcode' => '', 'price' => '']])
        ->call('save')
        ->assertHasNoErrors();

    expect(Category::count())->toBe(1);
});
