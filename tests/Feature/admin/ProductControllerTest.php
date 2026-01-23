<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class ProductControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function admin()
    {
        return User::factory()->create(['role' => 'admin']);
    }


    /* ============================================================
     |                       Miftahul Luthfi
     |============================================================ */


    /** 
     * TEST 1 - Default Sort
     * Jenis: POSITIF
     * Miftahul Luthfi
     */
    public function test_index_default_sort()
    {
        $this->actingAs($this->admin());

        $response = $this->get('/dashboard/admin/produk');

        $response->assertStatus(200);
        $response->assertInertia(fn($page) =>
            $page->where('sort.sort', 'nama')
                 ->where('sort.direction', 'asc')
        );
    }

    /** 
     * TEST 2 - Invalid Sort Field
     * Jenis: NEGATIF
     * Miftahul Luthfi
     */
    public function test_index_invalid_sort_field()
    {
        $this->actingAs($this->admin());

        $response = $this->get('/dashboard/admin/produk?sort=invalid');

        $response->assertStatus(200);
        $response->assertInertia(fn($page) =>
            $page->where('sort.sort', 'nama')
        );
    }

    /** 
     * TEST 5 - Empty Product List
     * Jenis: BOUNDARY
     * Miftahul Luthfi
     */
    public function test_index_empty_data()
    {
        $this->actingAs($this->admin());

        $response = $this->get('/dashboard/admin/produk');
        $response->assertStatus(200);
    }


    /* ============================================================
     |                       Faqih Rozaq
     |============================================================ */


    /** 
     * TEST 4 - Sort Harga DESC
     * Jenis: POSITIF
     * Faqih Rozaq
     */
    public function test_index_sort_harga_desc()
    {
        $this->actingAs($this->admin());

        $response = $this->get('/dashboard/admin/produk?sort=harga&direction=desc');

        $response->assertStatus(200);
        $response->assertInertia(fn($page) =>
            $page->where('sort.direction', 'desc')
                 ->where('sort.sort', 'harga')
        );
    }

    /** 
     * TEST 3 - Invalid Sort Direction
     * Jenis: NEGATIF
     * Faqih Rozaq
     */
    public function test_index_invalid_direction()
    {
        $this->actingAs($this->admin());

        $response = $this->get('/dashboard/admin/produk?direction=wrong');

        $response->assertStatus(200);
        $response->assertInertia(fn($page) =>
            $page->where('sort.direction', 'asc')
        );
    }

    /** 
     * TEST 6 - Banyak Data (200 produk)
     * Jenis: BOUNDARY
     * Faqih Rozaq
     */
    public function test_index_many_products()
    {
        $this->actingAs($this->admin());
        Product::factory()->count(200)->create();

        $response = $this->get('/dashboard/admin/produk');
        $response->assertStatus(200);
    }


    /* ============================================================
     |                       Agustyn Nanda
     |============================================================ */


    /** 
     * TEST 7 - Store tanpa gambar
     * Jenis: POSITIF
     * Agustyn Nanda
     */
    public function test_store_success_without_image()
    {
        $this->actingAs($this->admin());

        $data = [
            'nama' => 'Beras',
            'kategori' => 'sembako',
            'harga' => 50000,
            'stok' => 10,
        ];

        $response = $this->post('/dashboard/admin/produk', $data);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', $data);
    }

    /** 
     * TEST 9 - Gagal karena nama kosong
     * Jenis: NEGATIF
     * Agustyn Nanda
     */
    public function test_store_fail_no_name()
    {
        $this->actingAs($this->admin());

        $response = $this->post('/dashboard/admin/produk', [
            'nama' => '',
            'kategori' => 'snack',
            'harga' => 10000,
            'stok' => 10,
        ]);

        $response->assertSessionHasErrors(['nama']);
    }

    /** 
     * TEST 11 - Harga = 0
     * Jenis: BOUNDARY
     * Agustyn Nanda
     */
    public function test_store_boundary_harga_zero()
    {
        $this->actingAs($this->admin());

        $response = $this->post('/dashboard/admin/produk', [
            'nama' => 'Barang',
            'kategori' => 'frozen',
            'harga' => 0,
            'stok' => 1,
        ]);

        $response->assertRedirect(route('produk.index'));
    }


    /* ============================================================
     |                       Reihan Ananta
     |============================================================ */


    /** 
     * TEST 8 - Store dengan gambar
     * Jenis: POSITIF
     * Reihan Ananta
     */
    public function test_store_success_with_image()
    {
        $this->actingAs($this->admin());
        Storage::fake('public');

        $data = [
            'nama' => 'Snack',
            'kategori' => 'snack',
            'harga' => 10000,
            'stok' => 5,
            'gambar' => UploadedFile::fake()->create('foto.jpg', 1024, 'image/jpeg'),
        ];

        $response = $this->post('/dashboard/admin/produk', $data);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseCount('products', 1);
    }

    /** 
     * TEST 10 - Kategori salah
     * Jenis: NEGATIF
     * Reihan Ananta
     */
    public function test_store_fail_wrong_category()
    {
        $this->actingAs($this->admin());

        $response = $this->post('/dashboard/admin/produk', [
            'nama' => 'Test',
            'kategori' => 'elektronik',
            'harga' => 10000,
            'stok' => 10,
        ]);

        $response->assertSessionHasErrors(['kategori']);
    }

    /** 
     * TEST 12 - Gambar lebih dari 2MB
     * Jenis: BOUNDARY
     * Reihan Ananta
     */
    public function test_store_fail_large_image()
    {
        $this->actingAs($this->admin());
        Storage::fake('public');

        $response = $this->post('/dashboard/admin/produk', [
            'nama' => 'Test',
            'kategori' => 'snack',
            'harga' => 10000,
            'stok' => 5,
            'gambar' => UploadedFile::fake()->create('foto.jpg', 3000, 'image/jpeg'),
        ]);

        $response->assertSessionHasErrors(['gambar']);
    }


    /* ============================================================
     |                       Naufal Faris
     |============================================================ */


    /** 
     * TEST 13 - Update sukses
     * Jenis: POSITIF
     * Naufal Faris
     */
    public function test_update_success()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $response = $this->put('/dashboard/admin/produk/'.$produk->id, [
            'nama' => 'Updated',
            'kategori' => 'sembako',
            'harga' => 20000,
            'stok' => 2
        ]);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', ['nama' => 'Updated']);
    }

    /** 
     * TEST 14 - Stok negatif
     * Jenis: NEGATIF
     * Naufal Faris
     */
    public function test_update_fail_negative_stok()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $response = $this->put('/dashboard/admin/produk/'.$produk->id, [
            'nama' => 'A',
            'kategori' => 'frozen',
            'harga' => 10000,
            'stok' => -1,
        ]);

        $response->assertSessionHasErrors(['stok']);
    }

    /** 
     * TEST 16 - Update harga = 0
     * Jenis: BOUNDARY
     * Naufal Faris
     */
    public function test_update_boundary_harga_zero()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $response = $this->put('/dashboard/admin/produk/'.$produk->id, [
            'nama' => 'X',
            'kategori' => 'snack',
            'harga' => 0,
            'stok' => 5,
        ]);

        $response->assertRedirect(route('produk.index'));
    }


    /* ============================================================
     |                       Maulana Rangga
     |============================================================ */


    /** 
     * TEST 15 - Delete sukses
     * Jenis: POSITIF
     * Maulana Rangga
     */
    public function test_delete_success()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $response = $this->delete('/dashboard/admin/produk/'.$produk->id);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseMissing('products', ['id' => $produk->id]);
    }

    /** 
     * TEST 17 - Update kategori salah
     * Jenis: NEGATIF
     * Maulana Rangga
     */
    public function test_update_bad_category()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $response = $this->put('/dashboard/admin/produk/'.$produk->id, [
            'nama' => 'Test',
            'kategori' => 'lainnya',
            'harga' => 10000,
            'stok' => 3,
        ]);

        $response->assertSessionHasErrors(['kategori']);
    }

    /** 
     * TEST 18 - Double Delete
     * Jenis: BOUNDARY
     * Maulana Rangga
     */
    public function test_delete_twice()
    {
        $this->actingAs($this->admin());
        $produk = Product::factory()->create();

        $this->delete('/dashboard/admin/produk/'.$produk->id);
        $response = $this->delete('/dashboard/admin/produk/'.$produk->id);

        $response->assertStatus(404);
    }
}
