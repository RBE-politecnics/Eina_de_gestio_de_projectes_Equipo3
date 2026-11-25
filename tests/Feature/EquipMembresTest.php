<?php

use App\Models\Tasques;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

/**
 * Un projecte amb un administrador i un col·laborador.
 *
 * @return array{admin: User, membre: User, projecte: int}
 */
function projecteAmbEquip(): array
{
    $admin = User::query()->create(['email' => 'admin@example.com', 'password' => 'password']);
    $membre = User::query()->create(['email' => 'membre@example.com', 'password' => 'password']);

    $projecte = DB::table('projects')->insertGetId(['nom' => 'Projecte', 'created_at' => now(), 'updated_at' => now()]);
    $rolAdmin = DB::table('rols')->insertGetId(['nom' => 'Administrador']);
    $rolMembre = DB::table('rols')->insertGetId(['nom' => 'Col·laborador']);

    DB::table('projecte__usuaris')->insert([
        ['projecte_id' => $projecte, 'users_id' => $admin->id, 'rols_id' => $rolAdmin],
        ['projecte_id' => $projecte, 'users_id' => $membre->id, 'rols_id' => $rolMembre],
    ]);

    return ['admin' => $admin, 'membre' => $membre, 'projecte' => $projecte];
}

it('deixa a l\'administrador canviar el rol d\'un membre', function () {
    $p = projecteAmbEquip();

    $this->actingAs($p['admin'])
        ->put(route('equip.rol', [$p['projecte'], $p['membre']->id]), ['rol' => 'Administrador'])
        ->assertRedirect();

    $rol = DB::table('projecte__usuaris')
        ->join('rols', 'rols.id', '=', 'projecte__usuaris.rols_id')
        ->where('users_id', $p['membre']->id)
        ->value('rols.nom');

    expect($rol)->toBe('Administrador');
});

it('no deixa canviar el rol ni treure membres a un col·laborador', function () {
    $p = projecteAmbEquip();

    $this->actingAs($p['membre'])
        ->put(route('equip.rol', [$p['projecte'], $p['admin']->id]), ['rol' => 'Col·laborador'])
        ->assertForbidden();

    $this->actingAs($p['membre'])
        ->delete(route('equip.treure', [$p['projecte'], $p['admin']->id]))
        ->assertForbidden();
});

it('no deixa que el projecte es quedi sense administrador', function () {
    $p = projecteAmbEquip();

    $this->actingAs($p['admin'])
        ->put(route('equip.rol', [$p['projecte'], $p['admin']->id]), ['rol' => 'Col·laborador'])
        ->assertSessionHas('error');

    $this->actingAs($p['admin'])
        ->delete(route('equip.treure', [$p['projecte'], $p['admin']->id]))
        ->assertSessionHas('error');

    expect(DB::table('projecte__usuaris')->count())->toBe(2);
});

it('treu un membre i passa les seves tasques a l\'administrador', function () {
    $p = projecteAmbEquip();
    $estat = DB::table('estats')->insertGetId(['nom' => 'Per fer', 'bloqueja' => false]);

    $tasca = Tasques::query()->create([
        'projecte_id' => $p['projecte'],
        'users_id' => $p['membre']->id,
        'nom' => 'Tasca del membre',
        'estats_id' => $estat,
    ]);

    $this->actingAs($p['admin'])
        ->delete(route('equip.treure', [$p['projecte'], $p['membre']->id]))
        ->assertRedirect();

    expect(DB::table('projecte__usuaris')->where('users_id', $p['membre']->id)->exists())->toBeFalse();
    expect($tasca->fresh()->users_id)->toBe($p['admin']->id);
});
