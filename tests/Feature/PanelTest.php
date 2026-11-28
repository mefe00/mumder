<?php

it('redirects guests from /panel to the panel login', function () {
    $this->get('/panel')->assertRedirect('/panel/login');
});

it('shows the login page in Turkish', function () {
    $this->get('/panel/login')->assertOk()->assertSee('lang="tr"', false)->assertSee('Giriş Yap');
});

it('lets a user with a role open the dashboard', function () {
    $this->actingAs(userWithRole('editor'))->get('/panel')->assertOk();
});

it('does not expose the default /admin path', function () {
    $this->get('/admin')->assertNotFound();
});
