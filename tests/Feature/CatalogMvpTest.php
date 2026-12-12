<?php

namespace Tests\Feature;

use App\Jobs\ProcessCatalog;
use App\Models\Catalog;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CatalogMvpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_empleado_can_view_products_but_forbidden_from_admin_routes(): void
    {
        $empleado = User::where('email', 'empleado@example.com')->firstOrFail();

        // Empleado ve productos
        $response = $this->actingAs($empleado)->get('/products');
        $response->assertStatus(200);

        // Empleado recibe 403 en catálogos
        $responseCatalogs = $this->actingAs($empleado)->get('/catalogs');
        $responseCatalogs->assertStatus(403);

        // Empleado recibe 403 en proveedores
        $responseSuppliers = $this->actingAs($empleado)->get('/suppliers');
        $responseSuppliers->assertStatus(403);

        // Crear producto para prueba de edición
        $supplier = Supplier::create(['name' => 'Test Supplier']);
        $product = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'PROD-1',
            'variante' => '',
            'nombre' => 'Producto Test',
            'precio_divisa' => 10.00,
        ]);

        // Empleado recibe 403 en editar producto
        $responseEdit = $this->actingAs($empleado)->get("/products/{$product->id}/edit");
        $responseEdit->assertStatus(403);
    }

    public function test_admin_can_access_all_modules(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor con catálogo']);
        Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'catalogo.pdf',
            'path' => 'catalogs/catalogo.pdf',
            'status' => 'listo',
        ]);

        $this->actingAs($admin)->get('/products')->assertStatus(200);
        $this->actingAs($admin)
            ->get('/catalogs')
            ->assertStatus(200)
            ->assertSee('id="app-confirmation-dialog"', false)
            ->assertSee('data-confirm-title="Eliminar catálogo"', false)
            ->assertSee('name="supplier_name" id="supplier_name" required', false);
        $this->actingAs($admin)->get('/suppliers')->assertStatus(200);
    }

    public function test_admin_can_delete_catalog_and_its_linked_products_and_pdf(): void
    {
        Storage::fake('local');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor a eliminar']);
        $catalog = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'catalogo.pdf',
            'path' => 'catalogs/catalogo.pdf',
            'status' => 'listo',
        ]);
        Storage::disk('local')->put($catalog->path, 'pdf');

        $linkedProduct = Product::create([
            'supplier_id' => $supplier->id,
            'catalog_id' => $catalog->id,
            'codigo' => 'LINKED',
            'nombre' => 'Producto vinculado',
        ]);
        $otherProduct = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'OTHER',
            'nombre' => 'Producto sin vincular',
        ]);

        $this->actingAs($admin)
            ->delete(route('catalogs.destroy', $catalog))
            ->assertRedirect(route('catalogs.index'))
            ->assertSessionHas('status', 'Catálogo eliminado junto con 1 producto vinculado.');

        $this->assertDatabaseMissing('catalogs', ['id' => $catalog->id]);
        $this->assertDatabaseMissing('products', ['id' => $linkedProduct->id]);
        $this->assertDatabaseHas('products', ['id' => $otherProduct->id]);
        Storage::disk('local')->assertMissing($catalog->path);
    }

    public function test_admin_can_delete_catalog_while_it_is_processing(): void
    {
        Storage::fake('local');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor procesando']);
        $catalog = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'catalogo.pdf',
            'path' => 'catalogs/catalogo.pdf',
            'status' => 'procesando',
        ]);
        Storage::disk('local')->put($catalog->path, 'pdf');
        $product = Product::create([
            'supplier_id' => $supplier->id,
            'catalog_id' => $catalog->id,
            'codigo' => 'PROCESANDO',
            'nombre' => 'Producto durante procesamiento',
        ]);

        $this->actingAs($admin)
            ->delete(route('catalogs.destroy', $catalog))
            ->assertRedirect(route('catalogs.index'))
            ->assertSessionHas('status', 'Catálogo eliminado junto con 1 producto vinculado.');

        $this->assertDatabaseMissing('catalogs', ['id' => $catalog->id]);
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
        Storage::disk('local')->assertMissing($catalog->path);
    }

    public function test_admin_can_save_supplier_price_formulas_and_they_are_available_in_pricing(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor con fórmulas']);

        $this->actingAs($admin)
            ->get(route('suppliers.edit', $supplier))
            ->assertOk()
            ->assertSee('name="name"', false)
            ->assertSee('Archivar Proveedor');

        $this->actingAs($admin)
            ->put(route('suppliers.update', $supplier), [
                'name' => 'Proveedor renombrado',
                'formula_usd' => 'costo * 1.25',
                'formula_bs' => 'costo * 1.30',
                'tiempo_entrega' => '24 a 48 horas',
            ])
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', [
            'id' => $supplier->id,
            'name' => 'Proveedor renombrado',
            'formula_usd' => 'costo * 1.25',
            'formula_bs' => 'costo * 1.30',
            'tiempo_entrega' => '24 a 48 horas',
        ]);

        $this->actingAs($admin)
            ->get(route('pricing.index'))
            ->assertOk()
            ->assertSee('data-confirm-title="Actualizar precios"', false)
            ->assertSee('name="supplier_id" id="supplier_id" required', false)
            ->assertSee('Proveedor renombrado')
            ->assertSee('data-formula-usd="costo * 1.25"', false)
            ->assertSee('data-formula-bs="costo * 1.30"', false)
            ->assertSee('Costo en Divisa (USD / Ref)')
            ->assertSee('Precio de Venta en Bolívares (PVP Bs)');
    }

    public function test_archiving_supplier_preserves_data_and_removes_it_from_catalog_and_pricing_actions(): void
    {
        Storage::fake('local');
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor archivado']);
        $catalog = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'catalogo.pdf',
            'path' => 'catalogs/catalogo.pdf',
            'status' => 'listo',
        ]);
        Storage::disk('local')->put($catalog->path, 'pdf');
        $product = Product::create([
            'supplier_id' => $supplier->id,
            'catalog_id' => $catalog->id,
            'codigo' => 'ARCHIVED-1',
            'nombre' => 'Producto conservado',
            'precio_divisa' => 10.00,
        ]);

        $this->actingAs($admin)
            ->post(route('suppliers.archive', $supplier))
            ->assertRedirect(route('suppliers.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'is_active' => false]);
        $this->assertDatabaseHas('catalogs', ['id' => $catalog->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);
        Storage::disk('local')->assertExists($catalog->path);

        $pricingResponse = $this->actingAs($admin)
            ->get(route('pricing.index'))
            ->assertOk();
        $pricingResponse->assertDontSee('value="'.$supplier->id.'" data-formula-usd=', false);

        $this->actingAs($admin)
            ->post(route('pricing.apply'), [
                'supplier_id' => $supplier->id,
                'base_price' => 'divisa',
                'formula' => 'costo * 2',
                'target_price' => 'precio_venta_usd',
            ])
            ->assertSessionHasErrors('supplier_id');

        $this->actingAs($admin)
            ->post(route('catalogs.store'), [
                'supplier_name' => 'Proveedor archivado',
                'pdf' => UploadedFile::fake()->create('catalogo.pdf', 10, 'application/pdf'),
            ])
            ->assertSessionHasErrors('supplier_name');

        $this->actingAs($admin)
            ->post(route('suppliers.restore', $supplier))
            ->assertRedirect(route('suppliers.index'));

        $this->assertDatabaseHas('suppliers', ['id' => $supplier->id, 'is_active' => true]);
    }

    public function test_pricing_update_requires_one_supplier_and_only_changes_that_suppliers_products(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Proveedor seleccionado']);
        $otherSupplier = Supplier::create(['name' => 'Otro proveedor']);
        $selectedProduct = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'PRICE-SELECTED',
            'nombre' => 'Producto seleccionado',
            'precio_divisa' => 10.00,
            'precio_venta_usd' => 5.00,
        ]);
        $otherProduct = Product::create([
            'supplier_id' => $otherSupplier->id,
            'codigo' => 'PRICE-OTHER',
            'nombre' => 'Producto no seleccionado',
            'precio_divisa' => 20.00,
            'precio_venta_usd' => 7.00,
        ]);

        $this->actingAs($admin)
            ->post(route('pricing.apply'), [
                'base_price' => 'divisa',
                'formula' => 'costo * 2',
                'target_price' => 'precio_venta_usd',
            ])
            ->assertSessionHasErrors('supplier_id');

        $this->assertSame(5.00, (float) $selectedProduct->fresh()->precio_venta_usd);
        $this->assertSame(7.00, (float) $otherProduct->fresh()->precio_venta_usd);

        $this->actingAs($admin)
            ->post(route('pricing.apply'), [
                'supplier_id' => $supplier->id,
                'base_price' => 'divisa',
                'formula' => 'costo * 2',
                'target_price' => 'precio_venta_usd',
            ])
            ->assertRedirect(route('pricing.index'))
            ->assertSessionHas('status', 'Se actualizaron correctamente 1 precios de venta (precio_venta_usd).');

        $this->assertSame(20.00, (float) $selectedProduct->fresh()->precio_venta_usd);
        $this->assertSame(7.00, (float) $otherProduct->fresh()->precio_venta_usd);
    }

    public function test_product_list_shows_sale_prices_in_separate_currency_columns(): void
    {
        $empleado = User::where('email', 'empleado@example.com')->firstOrFail();
        $supplier = Supplier::create([
            'name' => 'Proveedor Precios',
            'tiempo_entrega' => '48 horas',
        ]);
        $both = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'BOTH',
            'nombre' => 'Ambos precios',
            'precio_venta_usd' => 12.50,
            'precio_venta_bs' => 450.25,
        ]);
        $bsOnly = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'BS',
            'nombre' => 'Solo bolívares',
            'precio_venta_bs' => 100.00,
        ]);
        $usdOnly = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'USD',
            'nombre' => 'Solo divisas',
            'precio_venta_usd' => 0,
        ]);

        $response = $this->actingAs($empleado)->get('/products');
        $response->assertOk()->assertSeeInOrder(['PVP Venta USD', 'PVP Venta Bs']);

        $document = new \DOMDocument;
        @$document->loadHTML($response->getContent());
        $xpath = new \DOMXPath($document);
        $headers = array_map(
            fn (\DOMElement $header) => trim($header->textContent),
            iterator_to_array($xpath->query('//table/thead/tr/th'))
        );
        $this->assertContains('Tiempo de Entrega', $headers);
        $this->assertNotContains('Variante', $headers);

        foreach ([
            [$both, '$12.50', 'Bs. 450.25'],
            [$bsOnly, 'Sin calcular', 'Bs. 100.00'],
            [$usdOnly, '$0.00', 'Sin calcular'],
        ] as [$product, $usd, $bs]) {
            $cells = $xpath->query("//tr[@onclick='openProductModal({$product->id})']/td");
            $this->assertSame('48 horas', trim($cells->item(2)->textContent));
            $this->assertSame($usd, trim($cells->item(5)->textContent));
            $this->assertSame($bs, trim($cells->item(6)->textContent));
        }
    }

    public function test_reuploading_same_catalog_updates_products_without_duplicates(): void
    {
        $supplier = Supplier::create(['name' => 'Supplier A']);
        $catalog1 = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'cat1.pdf',
            'path' => 'catalogs/cat1.pdf',
            'status' => 'listo',
        ]);

        // Simular primera inserción
        Product::updateOrCreate(
            ['supplier_id' => $supplier->id, 'codigo' => 'ABC-100', 'variante' => 'T1'],
            [
                'catalog_id' => $catalog1->id,
                'nombre' => 'Taladro V1',
                'precio_divisa' => 50.00,
            ]
        );

        $this->assertEquals(1, Product::count());

        $catalog2 = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'cat1_v2.pdf',
            'path' => 'catalogs/cat1_v2.pdf',
            'status' => 'listo',
        ]);

        // Simular actualización del mismo catálogo con nuevo precio
        Product::updateOrCreate(
            ['supplier_id' => $supplier->id, 'codigo' => 'ABC-100', 'variante' => 'T1'],
            [
                'catalog_id' => $catalog2->id,
                'nombre' => 'Taladro V1 Actualizado',
                'precio_divisa' => 55.00,
            ]
        );

        $this->assertEquals(1, Product::count());
        $updatedProd = Product::first();
        $this->assertEquals('Taladro V1 Actualizado', $updatedProd->nombre);
        $this->assertEquals(55.00, (float) $updatedProd->precio_divisa);
        $this->assertEquals($catalog2->id, $updatedProd->catalog_id);
    }

    public function test_catalog_status_marked_error_if_pdf_does_not_exist(): void
    {
        Storage::fake('local');

        $supplier = Supplier::create(['name' => 'Ghost Supplier']);
        $catalog = Catalog::create([
            'supplier_id' => $supplier->id,
            'original_name' => 'no_existe.pdf',
            'path' => 'catalogs/no_existe.pdf',
            'status' => 'pendiente',
        ]);

        $job = new ProcessCatalog($catalog);
        $job->handle();

        $catalog->refresh();
        $this->assertEquals('error', $catalog->status);
        $this->assertStringContainsString('no existe', $catalog->message);
    }

    public function test_product_detail_endpoint_returns_json(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create([
            'name' => 'Proveedor Detalle',
            'condiciones' => 'Contado',
            'tiempo_entrega' => '24h',
            'garantia_default' => '1 ano',
        ]);

        $product = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'DET-01',
            'variante' => 'V1',
            'nombre' => 'Esmeril Angular',
            'precio_divisa' => 89.50,
            'precio_bs' => 3500.00,
            'descripcion_tecnica' => '115mm 900W',
            'incluye' => 'Llave y mango',
            'garantia' => '1 ano',
            'revisar' => true,
            'revisar_motivo' => 'falta codigo',
        ]);

        $response = $this->actingAs($admin)->getJson("/products/{$product->id}");
        $response->assertStatus(200);
        $response->assertJson([
            'codigo' => 'DET-01',
            'variante' => 'V1',
            'nombre' => 'Esmeril Angular',
            'precio_divisa' => '89.50',
            'condiciones_proveedor' => 'Contado',
            'tiempo_entrega' => '24h',
            'incluye' => 'Llave y mango',
            'revisar' => true,
        ]);
    }

    public function test_editing_product_clears_revisar_flag(): void
    {
        $admin = User::where('email', 'admin@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Supplier Rev']);
        $product = Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'REV-01',
            'variante' => '',
            'nombre' => 'Producto Sin Revisar',
            'precio_divisa' => 20.00,
            'revisar' => true,
            'revisar_motivo' => 'falta precio divisa',
        ]);

        $response = $this->actingAs($admin)->put("/products/{$product->id}", [
            'codigo' => 'REV-01',
            'variante' => '',
            'nombre' => 'Producto Corregido',
            'precio_divisa' => 25.00,
            'precio_bs' => 1000.00,
        ]);

        $response->assertRedirect('/products');

        $product->refresh();
        $this->assertFalse($product->revisar);
        $this->assertNull($product->revisar_motivo);
        $this->assertEquals(25.00, (float) $product->precio_divisa);
    }

    public function test_login_route_works_and_register_route_is_disabled(): void
    {
        // Ruta de login responde 200 y permite autenticarse
        $responseLogin = $this->get('/login');
        $responseLogin->assertStatus(200);

        // Autenticación con credenciales del seeder
        $responseAuth = $this->post('/login', [
            'email' => 'empleado@example.com',
            'password' => 'password',
        ]);
        $responseAuth->assertRedirect('/products');
        $this->assertAuthenticated();

        // La ruta de registro está eliminada / no disponible (404)
        $this->post('/logout');
        $responseRegister = $this->get('/register');
        $responseRegister->assertStatus(404);
    }

    public function test_export_products_returns_valid_xlsx_file(): void
    {
        $empleado = User::where('email', 'empleado@example.com')->firstOrFail();
        $supplier = Supplier::create(['name' => 'Supplier Export']);
        Product::create([
            'supplier_id' => $supplier->id,
            'codigo' => 'XLSX-01',
            'variante' => '',
            'nombre' => 'Producto Exportación',
            'precio_divisa' => 45.50,
        ]);

        $response = $this->actingAs($empleado)->get('/products/export');
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('.xlsx', $response->headers->get('Content-Disposition') ?? '');
    }
}
