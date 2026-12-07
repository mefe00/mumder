<?php

use Illuminate\Support\Facades\DB;

it('reports a ready site without opening a browser session', function () {
    $this->getJson('/up')->assertOk()->assertExactJson(['status' => 'up'])->assertHeader('Cache-Control', 'no-store, private');
});

it('reports a database failure without returning the underlying connection details', function () {
    DB::partialMock()->shouldReceive('table')->once()->with('settings')->andThrow(new RuntimeException('Private database connection detail'));

    $this->getJson('/up')->assertStatus(503)->assertExactJson(['status' => 'down', 'component' => 'database'])
        ->assertDontSee('Private database connection detail');
});
