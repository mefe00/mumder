<?php

use App\Import\Legacy\ImportContext;
use App\Models\Person;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\Fixtures\Legacy\LegacySite;

beforeEach(function () {
    Storage::fake('public');

    $this->root = LegacySite::make([
        'image/Kurumsal/İl-Temsilciligi/a.webp',
        'image/Kurumsal/kurucu-üyeler/b.png',
        'uploads/notlar.html',
    ]);
    $this->ctx = ImportContext::make($this->root);
});

it('returns the real path of a file under the source root', function () {
    expect($this->ctx->sourcePath('image/Kurumsal/İl-Temsilciligi/a.webp'))
        ->toBe(realpath($this->root).'/image/Kurumsal/İl-Temsilciligi/a.webp')
        ->and($this->ctx->sourcePath('image/Kurumsal/kurucu-üyeler/b.png'))->not->toBeNull();
});

it('refuses paths that leave the source root or are not a regular file', function (string $relative) {
    // A real file just outside the root: traversal must not reach it.
    file_put_contents(dirname($this->root).'/mumder-secret-test', 'x');

    try {
        expect($this->ctx->sourcePath($relative))->toBeNull();
    } finally {
        @unlink(dirname($this->root).'/mumder-secret-test');
    }
})->with([
    'parent traversal' => '../../.env',
    'sibling by traversal' => '../mumder-secret-test',
    'inner traversal' => 'image/../../etc/passwd',
    'absolute path' => '/etc/passwd',
    'windows drive' => 'C:\\Windows\\win.ini',
    'backslash traversal' => '..\\..\\etc\\passwd',
    'null byte' => "image/a.webp\0.png",
    'empty' => '',
    'directory' => 'image',
    'missing file' => 'image/yok.webp',
]);

it('refuses symbolic links, even ones that stay inside the root', function () {
    symlink('/etc/passwd', $this->root.'/image/outside.webp');
    symlink($this->root.'/image/Kurumsal/İl-Temsilciligi/a.webp', $this->root.'/image/inside.webp');
    symlink('/etc', $this->root.'/image/etc-link');

    expect($this->ctx->sourcePath('image/outside.webp'))->toBeNull()
        ->and($this->ctx->sourcePath('image/inside.webp'))->toBeNull()
        ->and($this->ctx->sourcePath('image/etc-link/passwd'))->toBeNull();
});

it('reports a placeholder image and returns nothing', function () {
    expect($this->ctx->checkImage('Deneme Kişi', 'https://placehold.co/400x400?text=AK'))->toBeNull()
        ->and($this->ctx->report->missingImages())->toHaveCount(1)
        ->and($this->ctx->report->missingImages()[0])->toMatchArray([
            'owner' => 'Deneme Kişi',
            'path' => 'https://placehold.co/400x400?text=AK',
            'reason' => 'yer tutucu görsel vardı',
        ]);
});

it('reports a remote image as not downloaded', function (string $url) {
    expect($this->ctx->checkImage('Deneme Kişi', $url))->toBeNull()
        ->and($this->ctx->report->missingImages()[0]['reason'])->toBe('uzak görsel, indirilmedi');
})->with([
    'https' => 'https://example.com/x.webp',
    'http' => 'http://example.com/x.webp',
    'protocol relative' => '//example.com/x.webp',
    'look-alike host' => 'https://placehold.co.example.com/x.webp',
]);

it('reports an empty path as no image', function (?string $path) {
    expect($this->ctx->checkImage('Deneme Kişi', $path))->toBeNull()
        ->and($this->ctx->report->missingImages()[0]['reason'])->toBe('görsel yok');
})->with([null, '', '   ']);

it('reports a file that is not on disk', function () {
    $this->ctx->checkImage('Deneme Kişi', 'image/Kurumsal/Rektorlerimiz/yok.webp');

    expect($this->ctx->report->missingImages()[0])->toMatchArray([
        'path' => 'image/Kurumsal/Rektorlerimiz/yok.webp',
        'reason' => 'eksik dosya',
    ]);
});

it('never reads a path that leaves the root and lists it as a missing file', function (string $path) {
    expect($this->ctx->checkImage('Deneme Kişi', $path))->toBeNull()
        ->and($this->ctx->report->missingImages())->toHaveCount(1)
        ->and($this->ctx->report->missingImages()[0]['reason'])->toBe('eksik dosya')
        ->and($this->ctx->referencedFiles())->toBe([]);
})->with(['../../.env', '/etc/passwd']);

it('lists a symbolic link as a missing file', function () {
    symlink('/etc/passwd', $this->root.'/image/outside.webp');

    expect($this->ctx->checkImage('Deneme Kişi', 'image/outside.webp'))->toBeNull()
        ->and($this->ctx->report->missingImages()[0]['reason'])->toBe('eksik dosya');
});

it('refuses a file that is not an image', function () {
    expect($this->ctx->checkImage('Deneme Kişi', 'uploads/notlar.html'))->toBeNull()
        ->and($this->ctx->report->missingImages()[0]['reason'])->toBe('eksik dosya')
        ->and($this->ctx->referencedFiles())->toBe([]);
});

it('returns the real path of a found image and remembers it, in a dry run too', function (bool $dryRun) {
    $ctx = ImportContext::make($this->root, dryRun: $dryRun);
    $legacyPath = 'image/Kurumsal/İl-Temsilciligi/a.webp';

    expect($ctx->checkImage('Deneme Kişi', $legacyPath))->toBe(realpath($this->root).'/'.$legacyPath)
        ->and($ctx->referencedFiles())->toBe([$legacyPath])
        ->and($ctx->report->missingImages())->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
})->with([[false], [true]]);

it('copies a checked file, keeps the original and records the legacy path', function () {
    $person = Person::factory()->create();
    $legacyPath = 'image/Kurumsal/İl-Temsilciligi/a.webp';

    $real = $this->ctx->checkImage('Deneme Kişi', $legacyPath);
    $media = $this->ctx->attachChecked($person, 'photo', (string) $real, $legacyPath, 'Deneme Kişi');

    expect($media)->toBeInstanceOf(Media::class)
        ->and($media->getCustomProperty('legacy_path'))->toBe($legacyPath)
        ->and($media->getCustomProperty('alt'))->toBe('Deneme Kişi')
        ->and($media->collection_name)->toBe('photo')
        ->and(Storage::disk('public')->exists($media->getPathRelativeToRoot()))->toBeTrue()
        ->and(is_file($this->root.'/'.$legacyPath))->toBeTrue()
        ->and($this->ctx->report->missingImages())->toBe([]);
});

it('cuts the alt text at 160 characters', function () {
    $person = Person::factory()->create();
    $legacyPath = 'image/Kurumsal/kurucu-üyeler/b.png';

    $media = $this->ctx->attachChecked($person, 'photo', (string) $this->ctx->checkImage('Deneme Kişi', $legacyPath), $legacyPath, str_repeat('ğ', 200));

    expect(mb_strlen((string) $media->getCustomProperty('alt')))->toBe(160);
});

it('remembers each referenced file once', function () {
    $this->ctx->referenceFile('uploads/b.webp');
    $this->ctx->referenceFile('./uploads/a.webp');
    $this->ctx->referenceFile('uploads/b.webp');

    expect($this->ctx->referencedFiles())->toBe(['uploads/a.webp', 'uploads/b.webp']);
});
