<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mostra totes les pàgines a un usuari amb les dades de prova', function () {
    $this->seed();

    $usuari = User::where('email', 'superadmin@gmail.com')->first();

    $pagines = ['dashboard', 'projectes', 'tauler', 'equip', 'calendari', 'analitiques', 'configuracio.index'];

    foreach ($pagines as $pagina) {
        $this->actingAs($usuari)->get(route($pagina))->assertOk();
    }
});

it('la API torna els projectes de l\'usuari i tanca la sessió', function () {
    $this->seed();

    $usuari = User::where('email', 'superadmin@gmail.com')->first();

    $this->actingAs($usuari)->getJson(route('api.projectes'))->assertOk()->assertJsonCount(2);
    $this->actingAs($usuari)->postJson(route('api.logout'))->assertNoContent();
});
