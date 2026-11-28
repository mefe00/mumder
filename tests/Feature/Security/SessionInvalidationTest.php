<?php

it('logs out other sessions when the password changes', function () {
    $u = userWithRole('editor');
    $this->actingAs($u)->get('/panel')->assertOk();
    $u->update(['password' => 'yeni-parola-12345']);
    $this->get('/panel')->assertRedirect('/panel/login');
});

it('keeps the session when the password did not change', function () {
    $u = userWithRole('editor');
    $this->actingAs($u)->get('/panel')->assertOk();
    $u->update(['name' => 'Baska Ad']);
    $this->get('/panel')->assertOk();
});
