<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class Stage5SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_busquedas_crm_y_catalogo_enlazan_el_texto_como_dato(): void
    {
        $text = "O'Connor & Hijos";
        $customer = Cliente::create(['nombre' => $text, 'correo' => 'cliente@example.test']);
        Cliente::create(['nombre' => 'Otra persona', 'correo' => 'otro@example.test']);
        $product = $this->product(['name' => $text]);
        $this->product(['name' => 'Otra prenda']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        DB::enableQueryLog();

        try {
            $this->getJson('/clientes?'.http_build_query(['q' => $text]))->assertOk()
                ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $customer->id);
            $this->getJson('/catalogo?'.http_build_query(['buscar' => $text]))->assertOk()
                ->assertJsonCount(1, 'productos')->assertJsonPath('productos.0.id', $product->id);
            $queries = DB::getQueryLog();
        } finally {
            DB::disableQueryLog();
        }

        foreach (['clientes', 'products'] as $table) {
            $search = collect($queries)->first(fn ($query) => str_contains($query['query'], '"'.$table.'"')
                && in_array('%'.$text.'%', $query['bindings'], true));
            $this->assertNotNull($search, 'Falta el parámetro enlazado en '.$table);
            $this->assertStringContainsString('?', $search['query']);
            $this->assertStringNotContainsString($text, $search['query']);
        }
    }

    public function test_catalogo_rechaza_ordenamientos_fuera_de_la_lista_permitida(): void
    {
        $this->getJson('/catalogo?orden=no-soportado')->assertUnprocessable()->assertJsonValidationErrors('orden');
    }

    public function test_ficha_muestra_texto_con_signos_como_texto_escapado(): void
    {
        $title = 'Tee <Colección> & Edición';
        $product = $this->product(['name' => $title]);

        $this->get('/catalogo/'.$product->id)->assertOk()->assertSee($title)->assertDontSee($title, false);
    }

    public function test_registro_no_asocia_un_perfil_preexistente_del_crm(): void
    {
        $client = Cliente::create(['nombre' => 'Cliente previo', 'correo' => 'previo@example.test']);

        $this->postJson('/auth/registro', [
            'name' => 'Cuenta de prueba', 'email' => $client->correo, 'password' => 'PasswordDemoSeguro123!',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => $client->correo]);
        $this->assertSame('Cliente previo', $client->fresh()->nombre);
    }

    public function test_registro_publico_aplica_hash_y_respeta_rol_cliente(): void
    {
        $credentials = ['email' => 'alta@example.test', 'password' => 'PasswordDemoSeguro123!'];
        $this->postJson('/auth/registro', ['name' => 'Cliente nuevo', 'role' => 'admin', ...$credentials])
            ->assertCreated()->assertJsonPath('user.role', 'cliente')->assertJsonMissingPath('user.password');
        $user = User::where('email', $credentials['email'])->sole();
        $this->assertTrue(Hash::check($credentials['password'], $user->password));
        $this->assertNotSame($credentials['password'], $user->password);
        $this->getJson('/erp/metricas')->assertForbidden();
        $this->getJson('/clientes')->assertForbidden();
    }

    public function test_login_limita_intentos_repetidos(): void
    {
        $credentials = ['email' => 'inexistente@example.test', 'password' => 'PasswordDemoSeguro123!'];
        for ($attempt = 0; $attempt < 6; $attempt++) {
            $this->postJson('/auth/login', $credentials)->assertUnprocessable();
        }

        $this->postJson('/auth/login', $credentials)->assertTooManyRequests();
    }

    public function test_respuestas_web_protegen_contra_enmarcado_y_cache_de_sesion(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'same-origin')
            ->assertHeader('Content-Security-Policy', "base-uri 'self'; frame-ancestors 'none'; form-action 'self'; object-src 'none'");
        $session = $this->getJson('/sesion')->assertOk();
        $this->assertTrue($session->headers->hasCacheControlDirective('no-store'));
        $this->assertTrue($session->headers->hasCacheControlDirective('private'));
    }

    public function test_respaldo_para_imagen_ausente_y_url_valida_en_ficha(): void
    {
        $image = 'https://cdn.example.test/catalogo/pantalon.webp';
        $p = $this->product(['image' => $image]);

        $this->getJson('/catalogo/'.$p->id)->assertOk()->assertJsonPath('imagen_url', $image);
        $p->update(['image' => 'images/hf-studios/productos/no-existe.webp']);
        $this->getJson('/catalogo/'.$p->id)->assertOk()
            ->assertJsonPath('imagen_url', asset('images/hf-studios/productos/hoodie-esencial.webp'));
    }

    private function product(array $attributes): Product
    {
        return Product::create(array_replace([
            'name' => 'Prenda demo', 'category' => 'T-Shirt', 'price_cents' => 10000,
            'stock' => 5, 'image' => 'images/hf-studios/productos/tee-oversized.webp',
            'description' => 'Prenda de demostración.', 'active' => true,
        ], $attributes));
    }
}
