<?php

it('protects staging with separate credentials and marks responses as private', function () {
    app()->detectEnvironment(fn () => 'staging');

    $this->get('/up')->assertStatus(503);
    config(['app.demo_username' => 'preview-test', 'app.demo_password' => 'local-testing-value']);

    $this->get('/up')->assertUnauthorized()->assertHeader('WWW-Authenticate');
    $this->withHeader('Authorization', 'Basic '.base64_encode('preview-test:local-testing-value'))
        ->get('/up')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
