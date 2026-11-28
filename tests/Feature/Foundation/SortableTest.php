<?php

use Tests\Fixtures\SortableItem;

it('appends new records at the end', function () {
    SortableItem::create(['title' => 'a']);
    SortableItem::create(['title' => 'b']);
    expect(SortableItem::pluck('sort_order')->all())->toBe([1, 2]);
});

it('keeps an explicit position and orders by it', function () {
    SortableItem::create(['title' => 'a', 'sort_order' => 5]);
    SortableItem::create(['title' => 'b', 'sort_order' => 2]);
    expect(SortableItem::ordered()->pluck('title')->all())->toBe(['b', 'a']);
});
