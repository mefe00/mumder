<?php

use App\Casts\CleanHtml;
use App\Casts\SafeUrlCast;
use Illuminate\Database\Eloquent\Model;

function castFixture(): Model
{
    return new class extends Model
    {
        protected $guarded = [];

        protected function casts(): array
        {
            return [
                'body' => CleanHtml::class,
                'external' => SafeUrlCast::class,
                'link' => SafeUrlCast::class.':relative',
            ];
        }
    };
}

it('sanitizes rich text on assignment', function () {
    $model = castFixture();
    $model->body = '<p>a</p><script>x()</script>';
    expect($model->body)->toBe('<p>a</p>');
});

it('stores allow-listed urls and nulls the rest', function () {
    $model = castFixture();
    $model->external = 'javascript:alert(1)';
    $model->link = '/medya/haberler';
    expect($model->external)->toBeNull()->and($model->link)->toBe('/medya/haberler');

    $model->external = '/medya';
    expect($model->external)->toBeNull();

    $model->external = 'https://mumder.org.tr';
    expect($model->external)->toBe('https://mumder.org.tr');
});

it('passes null through', function () {
    $model = castFixture();
    $model->body = null;
    $model->link = null;
    expect($model->body)->toBeNull()->and($model->link)->toBeNull();
});
