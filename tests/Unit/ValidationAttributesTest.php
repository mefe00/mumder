<?php

use Illuminate\Support\Facades\Validator;

it('uses the Turkish attribute name in the password confirmation message', function () {
    $validator = Validator::make(
        ['password' => 'a', 'password_confirmation' => 'b'],
        ['password' => 'confirmed'],
    );

    expect($validator->errors()->first())->toBe('Parola tekrarı eşleşmiyor.');
});

it('uses the Turkish attribute name in the email message', function () {
    $validator = Validator::make(['email' => 'x'], ['email' => 'email']);

    expect($validator->errors()->first())
        ->toBe('E-posta adresi mutlaka geçerli bir e-posta adresi olmalıdır.');
});

it('uses the Turkish attribute name in the required message', function () {
    $validator = Validator::make(['name' => ''], ['name' => 'required']);

    expect($validator->errors()->first())->toBe('Ad soyad mutlaka gereklidir.');
});
