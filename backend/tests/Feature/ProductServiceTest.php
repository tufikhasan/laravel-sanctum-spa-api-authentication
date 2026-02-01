<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\User;
use App\Models\Product;
use App\Models\Category;
use App\Enums\ProductType;
use App\Services\Api\ProductService;
use App\Services\Global\FileUploadService;
use App\Services\Global\ImageUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\UploadedFile;

class ProductServiceTest extends TestCase
{
    use RefreshDatabase;

    protected ProductService $productService;
    protected $imageUploadServiceMock;
    protected $fileUploadServiceMock;
    protected User $user;
    protected Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        // Create user with factory if possible, otherwise manual creation
        // Assuming User factory exists and works standardly
        try {
            $this->user = User::factory()->create();
        } catch (\Exception $e) {
            // Fallback for manual user creation if factory has complex deps not met
            $this->user = User::create([
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
            ]);
        }

        Auth::login($this->user);

        // Create category
        try {
            $this->category = Category::factory()->create();
        } catch (\Exception $e) {
            $this->category = Category::create([
                'name' => 'Test Category',
                'slug' => 'test-category',
                'status' => true,
            ]);
        }

        $this->imageUploadServiceMock = $this->mock(ImageUploadService::class);
        $this->fileUploadServiceMock = $this->mock(FileUploadService::class);

        // Allow method chaining on mocks default behavior
        $this->imageUploadServiceMock->shouldReceive('setDirectory')->andReturnSelf();
        $this->imageUploadServiceMock->shouldReceive('uploadImage')->andReturn('path/to/image.jpg');

        $this->fileUploadServiceMock->shouldReceive('setDirectory')->andReturnSelf();
        $this->fileUploadServiceMock->shouldReceive('setMaxSize')->andReturnSelf();
        $this->fileUploadServiceMock->shouldReceive('upload')->andReturn('path/to/file.zip');

        $this->productService = app(ProductService::class);
    }

    public function test_store_simple_product()
    {
        $data = [
            'name' => 'Simple Product',
            'type' => ProductType::SIMPLE->value,
            'price' => 100,
            'sku' => 'SIMPLE-001',
            'quantity' => 10,
            'status' => true,
            'category_id' => $this->category->id,
        ];

        $product = $this->productService->store($data);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals(ProductType::SIMPLE, $product->type);
        $this->assertEquals('Simple Product', $product->name);
        $this->assertDatabaseHas('products', ['sku' => 'SIMPLE-001']);
    }

    public function test_store_variable_product()
    {
        $data = [
            'name' => 'Variable Product',
            'type' => ProductType::VARIABLE->value,
            'price' => 200, // Base price
            'sku' => 'VAR-001',
            'status' => true,
            'category_id' => $this->category->id,
            'variants' => [
                [
                    'sku' => 'VAR-001-S',
                    'price' => 200,
                    'stock' => 10,
                    'quantity' => 10,
                    'attributes' => []
                    // Assuming Attribute/Value factories or data setup needed, but for logic check passing empty is fine if valid
                    // Logic allows empty attributes in loop? Yes lines 74.
                ],
                [
                    'sku' => 'VAR-001-M',
                    'price' => 210,
                    'stock' => 15,
                    'quantity' => 15,
                    'attributes' => []
                ]
            ]
        ];

        $product = $this->productService->store($data);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals(ProductType::VARIABLE, $product->type);
        $this->assertCount(2, $product->variants);
        // Logic updates total quantity
        $this->assertEquals(25, $product->quantity);
    }

    public function test_store_digital_product()
    {
        $file = UploadedFile::fake()->create('ebook.pdf', 1000); // 1MB

        // Mock request file
        request()->files->set('file', $file);

        $data = [
            'name' => 'Digital Product',
            'type' => ProductType::DIGITAL->value,
            'price' => 50,
            'sku' => 'DIG-001',
            'quantity' => 999,
            'status' => true,
            'category_id' => $this->category->id,
            'file' => $file,
            'download_limit' => 5,
            'expire_days' => 30,
        ];

        $product = $this->productService->store($data);

        $this->assertInstanceOf(Product::class, $product);
        $this->assertEquals(ProductType::DIGITAL, $product->type);
        $this->assertNotNull($product->digitalDetails);
        $this->assertEquals(5, $product->digitalDetails->download_limit);
        $this->assertEquals('path/to/file.zip', $product->digitalDetails->file_path);
    }

    public function test_update_simple_product()
    {
        $product = Product::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => 'Old Name',
            'type' => ProductType::SIMPLE,
            'price' => 100,
            'sku' => 'OLD-SKU',
        ]);

        $data = [
            'name' => 'New Name',
            'price' => 150,
        ];

        $updatedProduct = $this->productService->update($product, $data);

        $this->assertEquals('New Name', $updatedProduct->name);
        $this->assertEquals(150, $updatedProduct->price);
    }

    public function test_update_product_replaces_thumbnail()
    {
        $product = Product::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => 'Thumbnail Product',
            'type' => ProductType::SIMPLE,
            'price' => 100,
            'sku' => 'THUMB-1',
            'thumbnail' => 'old/path.jpg'
        ]);

        $file = UploadedFile::fake()->image('new.jpg');
        request()->files->set('thumbnail', $file);

        $data = [
            'thumbnail' => $file
        ];

        // Expect delete to be called
        $this->imageUploadServiceMock->shouldReceive('delete')->once()->with('old/path.jpg');

        $this->productService->update($product, $data);
    }

    public function test_update_variable_product()
    {
        $product = Product::create([
            'user_id' => $this->user->id,
            'category_id' => $this->category->id,
            'name' => 'Var Product',
            'type' => ProductType::VARIABLE,
            'price' => 100,
            'sku' => 'VAR-OLD',
            'quantity' => 10
        ]);

        $variant1 = $product->variants()->create([
            'sku' => 'VAR-OLD-1',
            'price' => 100,
            'quantity' => 5
        ]);

        $data = [
            'variants' => [
                [
                    'id' => $variant1->id, // Update existing
                    'sku' => 'VAR-UPDATED-1',
                    'price' => 110,
                    'quantity' => 20
                ],
                [
                    'sku' => 'VAR-NEW-2', // Create new
                    'price' => 120,
                    'quantity' => 30,
                    'attributes' => []
                ]
            ]
        ];

        $updatedProduct = $this->productService->update($product, $data);

        $this->assertCount(2, $updatedProduct->variants);
        $this->assertEquals('VAR-UPDATED-1', $updatedProduct->variants->firstWhere('id', $variant1->id)->sku);
        $this->assertEquals(50, $updatedProduct->quantity); // 20 + 30
    }
}
