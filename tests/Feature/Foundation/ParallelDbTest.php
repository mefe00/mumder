<?php

use Illuminate\Support\Facades\DB;

it('allows the app user to create per-worktree test databases', function () {
    // A separate connection keeps these DDL statements (which commit implicitly)
    // out of the transaction RefreshDatabase wraps around the test.
    $connection = DB::connectUsing('db_probe', config('database.connections.'.config('database.default')), true);

    $connection->statement('CREATE DATABASE IF NOT EXISTS mumder_test_probe');
    $connection->statement('DROP DATABASE mumder_test_probe');
    expect(true)->toBeTrue();
});
