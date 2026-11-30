<?php

use App\Enums\PageTemplate;
use App\Models\Page;
use App\Support\PageData;
use Database\Seeders\SiteStructureSeeder;

function hasBodyFor(?string $body): bool
{
    $page = Page::factory()->published()->create(['template' => PageTemplate::Default, 'body' => $body]);

    return PageData::for($page, [$page])['hasBody'];
}

it('has no body when it is empty, only blanks or only markup', function (?string $body) {
    expect(hasBodyFor($body))->toBeFalse();
})->with([
    'null' => [null],
    'empty' => [''],
    'spaces' => ["  \n\t "],
    'nbsp entity' => ['<p>&nbsp;</p>'],
    'nbsp characters' => ["<p>\u{00A0}\u{00A0}</p><p> </p>"],
    'empty tags' => ['<p></p><div><br></div>'],
]);

it('has no body when it is the seeder placeholder', function () {
    expect(hasBodyFor(SiteStructureSeeder::PLACEHOLDER))->toBeFalse()
        ->and(hasBodyFor('<h2>'.strip_tags(SiteStructureSeeder::PLACEHOLDER).'</h2>'))->toBeFalse();
});

it('has a body when there is real text', function () {
    expect(hasBodyFor('<p>Derneğimiz 1999 yılında kuruldu.</p>'))->toBeTrue()
        ->and(hasBodyFor('<p>&nbsp;Merhaba&nbsp;</p>'))->toBeTrue();
});
