<?php

use App\Models\Newsletter;

it('lists the bulletins newest issue first with 12 per page', function () {
    foreach (range(1, 13) as $i) {
        Newsletter::factory()->create(['title' => "Sayı {$i}", 'issue_date' => now()->subMonths(20 - $i)->toDateString()]);
    }

    $response = $this->get('/medya/bulten')->assertOk()
        ->assertSee('<title>Bülten | MÜMDER</title>', false);

    expect(substr_count($response->getContent(), '<h1'))->toBe(1)
        ->and($response->viewData('newsletters'))->toHaveCount(12)
        ->and($response->viewData('newsletters')->first()->title)->toBe('Sayı 13')
        ->and($this->get('/medya/bulten?page=2')->viewData('newsletters')->pluck('title')->all())->toBe(['Sayı 1']);
});

it('leaves out deleted bulletins', function () {
    Newsletter::factory()->create(['title' => 'Yayında']);
    Newsletter::factory()->create(['title' => 'Silinmiş'])->delete();

    expect($this->get('/medya/bulten')->viewData('newsletters')->pluck('title')->all())->toBe(['Yayında']);
});

it('prints the PDF link of a bulletin that has one', function () {
    $newsletter = Newsletter::factory()->create(['title' => 'PDF li sayı']);
    $path = sys_get_temp_dir().'/bulten-'.uniqid().'.pdf';
    file_put_contents($path, "%PDF-1.4\n1 0 obj\n<< /Type /Catalog >>\nendobj\ntrailer\n<< /Root 1 0 R >>\n%%EOF\n");
    $newsletter->addMedia($path)->toMediaCollection('pdf');
    Newsletter::factory()->create(['title' => 'PDF siz sayı']);

    $url = $newsletter->fresh()->pdfUrl();

    expect($url)->toBeString();

    $this->get('/medya/bulten')->assertOk()->assertSee($url, false)->assertSee('PDF li sayı')->assertSee('PDF siz sayı');
});

it('names the bulletins route', function () {
    expect(route('bulten.index', absolute: false))->toBe('/medya/bulten');
});
