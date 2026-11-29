<?php

use App\Filament\Resources\AlumniStories\Pages\EditAlumniStory;
use App\Filament\Resources\AlumniStories\Pages\ListAlumniStories;
use App\Filament\Resources\Boards\Pages\ListBoards;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Galleries\Pages\EditGallery;
use App\Filament\Resources\Galleries\Pages\ListGalleries;
use App\Filament\Resources\PartnerInstitutions\Pages\EditPartnerInstitution;
use App\Filament\Resources\PartnerInstitutions\Pages\ListPartnerInstitutions;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\AlumniStory;
use App\Models\Board;
use App\Models\BoardMember;
use App\Models\Event;
use App\Models\Gallery;
use App\Models\PartnerInstitution;
use App\Models\Post;
use App\Models\Project;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Notification;
use Livewire\Livewire;

dataset('soft-deleted resources', [
    'posts' => [Post::class, ListPosts::class, EditPost::class],
    'events' => [Event::class, ListEvents::class, EditEvent::class],
    'galleries' => [Gallery::class, ListGalleries::class, EditGallery::class],
    'projects' => [Project::class, ListProjects::class, EditProject::class],
    'alumni stories' => [AlumniStory::class, ListAlumniStories::class, EditAlumniStory::class],
    'partner institutions' => [PartnerInstitution::class, ListPartnerInstitutions::class, EditPartnerInstitution::class],
]);

it('lets the editor permanently delete a trashed record from the list, the edit page and in bulk', function (string $model, string $list, string $edit) {
    $editor = userWithRole('editor');

    $fromList = $model::factory()->create();
    $fromList->delete();

    Livewire::actingAs($editor)->test($list)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$fromList])
        ->callAction(TestAction::make('forceDelete')->table($fromList));

    expect($model::withTrashed()->whereKey($fromList->getKey())->exists())->toBeFalse();

    $fromEdit = $model::factory()->create();
    $fromEdit->delete();

    Livewire::actingAs($editor)->test($edit, ['record' => $fromEdit->getKey()])
        ->callAction(ForceDeleteAction::class);

    expect($model::withTrashed()->whereKey($fromEdit->getKey())->exists())->toBeFalse();

    $a = $model::factory()->create();
    $b = $model::factory()->create();
    $a->delete();
    $b->delete();

    Livewire::actingAs($editor)->test($list)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$a->getKey(), $b->getKey()])
        ->callAction(TestAction::make('forceDelete')->table()->bulk());

    expect($model::withTrashed()->count())->toBe(0);
})->with('soft-deleted resources');

it('hides permanent deletion from the viewer', function (string $model, string $list, string $edit) {
    $record = $model::factory()->create();
    $record->delete();

    $viewer = userWithRole('izleyici');

    Livewire::actingAs($viewer)->test($list)
        ->filterTable('trashed', 0)
        ->assertCanSeeTableRecords([$record])
        ->assertActionHidden(TestAction::make('forceDelete')->table($record));

    $this->actingAs($viewer)->get(route($edit::getRouteName(), ['record' => $record->getKey()]))->assertForbidden();

    expect($model::withTrashed()->whereKey($record->getKey())->exists())->toBeTrue();
})->with('soft-deleted resources');

it('refuses to force delete a gallery used by a post', function () {
    $gallery = Gallery::factory()->create(['title' => 'Mezuniyet Galerisi']);
    Post::factory()->create(['title' => 'Mezuniyet Töreni', 'gallery_id' => $gallery->id]);
    $trashedPost = Post::factory()->create(['title' => 'Eski Haber', 'gallery_id' => $gallery->id]);
    $trashedPost->delete();
    $gallery->delete();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListGalleries::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($gallery))
        ->assertNotified(Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body('Mezuniyet Galerisi (Eski Haber, Mezuniyet Töreni) galerisi haberlerde kullanıldığı için kalıcı olarak silinemez; önce haberlerden galeriyi kaldırın. Galeriyi çöp kutusunda bırakabilirsiniz.')
            ->persistent());

    Livewire::actingAs($editor)->test(EditGallery::class, ['record' => $gallery->getKey()])
        ->callAction(ForceDeleteAction::class)
        ->assertNotified('Kalıcı silme yapılamadı');

    expect(Gallery::withTrashed()->whereKey($gallery->id)->exists())->toBeTrue()
        ->and(Post::query()->where('gallery_id', $gallery->id)->count())->toBe(1);
});

it('force deletes a gallery once no post uses it', function () {
    $gallery = Gallery::factory()->create();
    $post = Post::factory()->create(['gallery_id' => $gallery->id]);
    $post->forceDelete();
    $gallery->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->filterTable('trashed', 0)
        ->callAction(TestAction::make('forceDelete')->table($gallery));

    expect(Gallery::withTrashed()->whereKey($gallery->id)->exists())->toBeFalse();
});

it('bulk force delete keeps referenced galleries and names them', function () {
    $used = Gallery::factory()->create(['title' => 'Kullanılan Galeri']);
    Post::factory()->create(['title' => 'Haber Bir', 'gallery_id' => $used->id]);
    $free = Gallery::factory()->create(['title' => 'Boşta Galeri']);
    $used->delete();
    $free->delete();

    Livewire::actingAs(userWithRole('editor'))->test(ListGalleries::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$used->getKey(), $free->getKey()])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified(Notification::make()
            ->danger()
            ->title('Kalıcı silme yapılamadı')
            ->body('Kullanılan Galeri (Haber Bir) galerisi haberlerde kullanıldığı için kalıcı olarak silinemez; önce haberlerden galeriyi kaldırın. Galeriyi çöp kutusunda bırakabilirsiniz.')
            ->persistent());

    expect(Gallery::withTrashed()->whereKey($used->id)->exists())->toBeTrue()
        ->and(Gallery::withTrashed()->whereKey($free->id)->exists())->toBeTrue();
});

it('board bulk warning uses singular and plural correctly', function () {
    $first = Board::factory()->create(['name' => 'Birinci Kurul']);
    $second = Board::factory()->create(['name' => 'İkinci Kurul']);
    BoardMember::factory()->create(['board_id' => $first->id]);
    BoardMember::factory()->create(['board_id' => $second->id]);
    $first->delete();
    $second->delete();

    $warning = fn (string $body): Notification => Notification::make()
        ->danger()
        ->title('Kalıcı silme yapılamadı')
        ->body($body)
        ->persistent();

    $editor = userWithRole('editor');

    Livewire::actingAs($editor)->test(ListBoards::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$first->getKey()])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified($warning('Birinci Kurul kurulunun üyeleri var ya da bir sayfa bu kurula bağlı; önce üyeleri kaldırın ve sayfanın kurulunu değiştirin. Kurulu çöp kutusunda bırakabilirsiniz.'));

    Livewire::actingAs($editor)->test(ListBoards::class)
        ->filterTable('trashed', 0)
        ->selectTableRecords([$first->getKey(), $second->getKey()])
        ->callAction(TestAction::make('forceDelete')->table()->bulk())
        ->assertNotified($warning('Birinci Kurul, İkinci Kurul kurullarının üyeleri var ya da bir sayfa bu kurullara bağlı; önce üyeleri kaldırın ve sayfaların kurulunu değiştirin. Kurulları çöp kutusunda bırakabilirsiniz.'));
});
