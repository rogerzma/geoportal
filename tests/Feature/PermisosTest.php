<?php

namespace Tests\Feature;

use App\Models\Cultivo;
use App\Models\Poligono;
use App\Models\PracticaImplementada;
use App\Models\UnidadProduccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Usa la base "geoportal_test" (ver phpunit.xml), que debe existir con PostGIS.
 */
class PermisosTest extends TestCase
{
    use RefreshDatabase;

    // Se ejecuta antes de borrar tablas: nunca tocar una base que no sea de pruebas.
    protected function beforeRefreshingDatabase()
    {
        $base = config('database.connections.' . config('database.default') . '.database');

        if ($base !== 'geoportal_test') {
            throw new \RuntimeException("Las pruebas requieren geoportal_test, no \"$base\". Ejecute: php artisan config:clear");
        }
    }

    private function usuario(string $rol, ?User $creador = null): User
    {
        return User::factory()->create(['tipo_usuario' => $rol, 'created_by' => $creador?->id, 'telefono' => '4920000000']);
    }

    private function up(User $creador, ?User $capturista = null): UnidadProduccion
    {
        return UnidadProduccion::create([
            'nombre_up' => 'UP', 'localidad' => 'L', 'responsable' => 'R', 'telefono' => '1',
            'created_by' => $creador->id, 'capturista_id' => $capturista?->id,
        ]);
    }

    private function datosPoligono(UnidadProduccion $up, float $x = -102): array
    {
        $y = 22;
        $p = [[$x, $y], [$x + .01, $y], [$x + .01, $y + .01], [$x, $y]];

        return [
            'nombre' => 'P',
            'coordenadas' => json_encode(array_map(fn ($c) => ['lat' => $c[1], 'lng' => $c[0]], array_slice($p, 0, 3))),
            'cultivo_id' => Cultivo::firstOrCreate(['nombre' => 'Maiz'], ['categoria' => 'Cereal', 'color' => '#F9A825'])->id,
            'practica_implementada_id' => PracticaImplementada::firstOrCreate(['clave' => 'AS'], ['nombre' => 'Suelo'])->id,
            'geom' => 'POLYGON((' . implode(', ', array_map(fn ($c) => "$c[0] $c[1]", $p)) . '))',
            'fecha_creacion' => '2026-01-01',
            'up_id' => $up->id,
        ];
    }

    private function poligono(User $autor, UnidadProduccion $up, float $x = -102): Poligono
    {
        $d = $this->datosPoligono($up, $x);
        $d['geom'] = DB::raw("ST_GeomFromText('{$d['geom']}', 4326)");

        return Poligono::create($d + ['cultivo' => 'Maiz', 'user_id' => $autor->id]);
    }

    public function test_registro_publico_deshabilitado(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
        $this->get('/login')->assertOk();
    }

    public function test_comando_crea_root_que_puede_iniciar_sesion(): void
    {
        $this->artisan('geoportal:crear-root')
            ->expectsQuestion('Nombre', 'Root')
            ->expectsQuestion('Correo', 'root@example.com')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'clave-segura-123')
            ->expectsQuestion('Confirmar contraseña', 'clave-segura-123')
            ->assertSuccessful();

        $this->post('/login', ['email' => 'root@example.com', 'password' => 'clave-segura-123'])->assertRedirect('/root');
        $this->get('/root')->assertOk();
    }

    public function test_comando_rechaza_contrasena_distinta(): void
    {
        $this->artisan('geoportal:crear-root')
            ->expectsQuestion('Nombre', 'Root')
            ->expectsQuestion('Correo', 'root@example.com')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres)', 'clave-segura-123')
            ->expectsQuestion('Confirmar contraseña', 'otra')
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_api_privada_exige_sesion(): void
    {
        $root = $this->usuario('root');
        $up = $this->up($root);
        $p = $this->poligono($root, $up);

        foreach (['/api/poligonos', "/api/poligonos/up/$up->id", "/api/poligonos/otras-up/$up->id"] as $url) {
            $this->getJson($url)->assertUnauthorized();
        }
        $this->postJson('/api/poligonos', [])->assertUnauthorized();
        $this->postJson('/api/poligonos/verificar-solapamiento', [])->assertUnauthorized();
        $this->deleteJson("/api/poligonos/$p->id")->assertUnauthorized();
        $this->deleteJson("/api/usuarios/$root->id")->assertUnauthorized();

        // Eliminadas: crear, consultar o modificar usuarios por la API.
        $this->assertContains($this->postJson('/api/usuarios', [])->status(), [404, 405]);
        $this->assertContains($this->getJson("/api/usuarios/$root->id")->status(), [404, 405]);
        $this->assertModelExists($p);
        $this->assertModelExists($root);
    }

    public function test_mapa_publico_funciona_sin_datos_personales(): void
    {
        $root = $this->usuario('root');
        $this->poligono($root, $this->up($root));

        $r = $this->getJson('/api/mapa-inicial')->assertOk()->assertJsonCount(1);
        $this->assertEqualsCanonicalizing(
            ['id', 'nombre', 'cultivo', 'coordenadas', 'fecha_creacion', 'up_id'],
            array_keys($r->json(0))
        );
        $this->assertIsString($r->json('0.coordenadas'));

        $this->getJson('/api/poligonos/total')->assertOk()->assertJson(['poligonos_totales' => 1]);
        $this->assertGreaterThan(0, $this->getJson('/api/poligonos/hectareas-totales')->json('hectareas_totales'));
        $this->getJson('/api/poligonos/hectareas-por-cultivo')->assertOk()->assertJsonFragment(['cultivo' => 'Maiz']);
        $this->get('/')->assertOk();
    }

    public function test_cada_rol_solo_crea_los_roles_permitidos(): void
    {
        $permitidos = [
            'root' => ['administrador', 'tecnico', 'jefe_operativo', 'capturista'],
            'administrador' => ['tecnico', 'jefe_operativo', 'capturista'],
            'tecnico' => ['jefe_operativo', 'capturista'],
            'jefe_operativo' => ['capturista'],
            'capturista' => [],
        ];

        foreach ($permitidos as $rol => $lista) {
            $auth = $this->usuario($rol);
            foreach (array_keys($permitidos) as $nuevo) {
                $r = $this->actingAs($auth)->postJson('/usuarios', [
                    'name' => 'N', 'email' => "$rol-$nuevo@example.com", 'password' => 'secreto', 'telefono' => '1', 'tipo_usuario' => $nuevo,
                ]);
                $esperado = in_array($nuevo, $lista) ? 200 : ($lista ? 422 : 403);
                $this->assertSame($esperado, $r->status(), "$rol crea $nuevo");
            }
        }
    }

    public function test_edicion_y_borrado_de_usuarios_por_jerarquia(): void
    {
        $root = $this->usuario('root');
        $otroRoot = $this->usuario('root');
        $admin = $this->usuario('administrador', $root);
        $propio = $this->usuario('tecnico', $admin);
        $ajeno = $this->usuario('tecnico', $root);

        $this->actingAs($admin);
        $this->get("/admin/modificar-usuario/$propio->id")->assertOk()->assertDontSee('value="root"', false);
        $this->put("/admin/usuarios/$propio->id", ['name' => 'Nuevo', 'tipo_usuario' => 'capturista', 'password' => null])
            ->assertRedirect('/admin/usuarios');
        $this->assertSame('capturista', $propio->fresh()->tipo_usuario);
        $this->putJson("/admin/usuarios/$propio->id", ['tipo_usuario' => 'root'])->assertUnprocessable();

        $this->get("/admin/modificar-usuario/$ajeno->id")->assertForbidden();
        $this->getJson("/usuarios/$ajeno->id")->assertForbidden();
        $this->putJson("/usuarios/$ajeno->id", ['password' => 'hackeado'])->assertForbidden();
        $this->deleteJson("/api/usuarios/$ajeno->id")->assertForbidden();
        $this->deleteJson("/api/usuarios/$root->id")->assertForbidden();
        $this->deleteJson("/api/usuarios/$propio->id")->assertOk();

        $this->actingAs($root);
        $this->get("/root/modificar-usuario/$ajeno->id")->assertOk();
        $this->deleteJson("/api/usuarios/$otroRoot->id")->assertForbidden();
        $this->deleteJson("/api/usuarios/$ajeno->id")->assertOk();

        // Cuenta propia: cambia contraseña, conserva el rol.
        $this->put("/root/usuarios/$root->id", ['tipo_usuario' => 'administrador', 'password' => 'nueva-clave'])->assertRedirect();
        $this->assertSame('root', $root->fresh()->tipo_usuario);
        $this->assertTrue(Hash::check('nueva-clave', $root->fresh()->password));
    }

    public function test_no_borra_usuario_con_poligonos(): void
    {
        $root = $this->usuario('root');
        $tecnico = $this->usuario('tecnico', $root);
        $p = $this->poligono($tecnico, $this->up($tecnico));

        $this->actingAs($root)->deleteJson("/api/usuarios/$tecnico->id")->assertStatus(409);
        $this->assertModelExists($p);
    }

    public function test_todos_los_roles_trabajan_en_su_up_y_no_en_la_ajena(): void
    {
        $x = -103.0;
        $ajena = $this->up($this->usuario('tecnico'));

        foreach (['root', 'administrador', 'tecnico', 'jefe_operativo', 'capturista'] as $rol) {
            $auth = $this->usuario($rol);
            $this->actingAs($auth);
            $ruta = $rol === 'administrador' ? 'admin' : $rol;
            $up = $rol === 'capturista' ? $this->up($this->usuario('tecnico'), $auth) : $this->up($auth);
            $x += .1;

            $id = $this->postJson('/api/poligonos', $this->datosPoligono($up, $x) + ['user_id' => $ajena->created_by])
                ->assertCreated()->json('poligono.id');
            $this->assertSame($auth->id, (int) Poligono::find($id)->user_id, "$rol: autor");

            $this->postJson('/api/poligonos/verificar-solapamiento', ['geom' => $this->datosPoligono($up, $x)['geom'], 'up_id' => $up->id])
                ->assertOk()->assertJson(['solapado' => false]);
            $r = $this->getJson("/api/poligonos/up/$up->id")->assertOk()->assertJsonCount(1);
            $this->assertEqualsCanonicalizing(['id', 'name'], array_keys($r->json('0.user')));
            $this->getJson('/api/poligonos')->assertOk();
            $this->putJson("/$ruta/poligonos/$id", ['nombre' => 'Editado'])->assertOk();
            $this->get("/$ruta/up/poligonos?up_id=$up->id")->assertOk();
            $this->get("/$ruta/crear-up")->assertOk();

            $x += .1;
            $pAjeno = $this->poligono(User::find($ajena->created_by), $ajena, $x);
            $total = in_array($rol, ['root', 'administrador']);
            if (!$total) {
                $this->postJson('/api/poligonos', $this->datosPoligono($ajena, $x))->assertForbidden();
                $this->getJson("/api/poligonos/up/$ajena->id")->assertOk()->assertJsonCount(0);
                $this->deleteJson("/api/poligonos/$pAjeno->id")->assertForbidden();
            }
            $otras = $this->getJson("/api/poligonos/otras-up/$up->id")->assertOk();
            $this->assertEqualsCanonicalizing(['id', 'up_id', 'coordenadas'], array_keys($otras->json(0)));

            $this->deleteJson("/api/poligonos/$id")->assertOk();
            $pAjeno->delete();
        }
    }

    public function test_sigue_bloqueando_traslapes_entre_up(): void
    {
        $root = $this->usuario('root');
        $this->poligono($root, $this->up($root));
        $this->actingAs($root)->postJson('/api/poligonos', $this->datosPoligono($this->up($root)))->assertUnprocessable();
    }

    public function test_administrador_registra_cultivo_desde_su_formulario(): void
    {
        $this->actingAs($this->usuario('administrador'));
        $this->get('/admin/registro-cultivos')->assertOk()
            ->assertSee(route('admin.cultivos.store'), false)
            ->assertDontSee(route('root.cultivos.store') . '"', false);
        $this->postJson('/admin/cultivos', ['nombre' => 'Chia', 'categoria' => 'Otra', 'color' => '#112233', 'activo' => 1])->assertSuccessful();
    }

    public function test_crea_up_y_exporta_kml(): void
    {
        $root = $this->usuario('root');
        $this->actingAs($root)->postJson('/unidades-produccion', ['nombre_up' => 'A', 'localidad' => 'B', 'responsable' => 'C', 'telefono' => '1'])->assertCreated();
        $this->poligono($root, UnidadProduccion::first());
        $this->get('/root/poligonos/exportar-kml')->assertOk();
    }
}
