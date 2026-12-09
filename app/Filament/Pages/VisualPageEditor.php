<?php

namespace App\Filament\Pages;

use App\Enums\NavigationGroup;
use App\Models\Page as SitePage;
use App\Models\User;
use App\Models\VisualLayout;
use App\Models\VisualLayoutVersion;
use App\Rules\RealMimeTypeRule;
use App\Support\VisualSections;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

class VisualPageEditor extends Page
{
    use WithFileUploads;

    protected static ?string $slug = 'gorsel-duzenleyici';

    protected static ?string $navigationLabel = 'Görsel Düzenleyici';

    protected static ?string $title = 'Görsel Düzenleyici';

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Site;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?int $navigationSort = 2;

    protected Width|string|null $maxContentWidth = Width::Full;

    protected string $view = 'filament.pages.visual-page-editor';

    #[Locked]
    public string $target = VisualSections::HOME;

    public ?TemporaryUploadedFile $visualImage = null;

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $user->canAccessPanel(Filament::getPanel('panel'))
            && ($user->can('pages.update') || $user->can('pages.update_scholarship'));
    }

    public function mount(): void
    {
        $user = $this->user();
        $requested = request()->query('sayfa');
        if (is_string($requested)) {
            $this->target = $requested;
        } elseif (! VisualSections::allows($user, $this->target, 'update')) {
            $default = SitePage::query()->whereIn('id', SitePage::sectionIds('burs'))->orderBy('id')->first();
            abort_unless($default instanceof SitePage, 403);
            $this->target = VisualSections::keyFor($default);
        }

        $this->authorizeTarget();
    }

    /** @return array<string,mixed> */
    protected function getViewData(): array
    {
        $user = $this->authorizeTarget();
        $targets = $user->can('pages.update') ? [VisualSections::HOME => 'Ana Sayfa'] : [];
        $pages = SitePage::query()->orderBy('title');
        if (! $user->can('pages.update')) {
            $pages->whereIn('id', SitePage::sectionIds('burs'));
        }
        foreach ($pages->get(['id', 'slug', 'title']) as $page) {
            $targets[VisualSections::keyFor($page)] = $page->title.' · '.$page->slug;
        }

        return [
            'targets' => $targets,
            'editor' => [
                ...$this->state($this->layout()),
                'canPublish' => VisualSections::allows($user, $this->target, 'publish'),
                'preview' => route('visual-editor.preview', ['target' => $this->target]),
                'labels' => VisualSections::labels($this->target),
            ],
        ];
    }

    /**
     * @param  array<mixed>  $sections
     * @return array<string,mixed>
     */
    public function saveDraft(array $sections, int $revision): array
    {
        $this->authorizeTarget();
        try {
            $validated = VisualSections::validate($this->target, $sections);
        } catch (ValidationException $exception) {
            return ['error' => collect($exception->errors())->flatten()->first()];
        }

        return $this->change($revision, function (VisualLayout $layout) use ($validated): void {
            $layout->draft = $validated;
        });
    }

    /** @return array<string,mixed> */
    public function publishDraft(int $revision): array
    {
        $user = $this->authorizeTarget('publish');

        return $this->change($revision, function (VisualLayout $layout) use ($user): void {
            if ($layout->draft === null) {
                return;
            }

            if ($layout->published === null) {
                $layout->versions()->create(['sections' => VisualSections::defaults($this->target)]);
            }

            $layout->versions()->create(['sections' => $layout->draft, 'user_id' => $user->id]);
            $layout->published = $layout->draft;
            $layout->draft = null;
        });
    }

    /** @return array<string,mixed> */
    public function restoreVersion(int $id, int $revision): array
    {
        $this->authorizeTarget();

        return $this->change($revision, function (VisualLayout $layout) use ($id): void {
            /** @var VisualLayoutVersion $version */
            $version = $layout->versions()->findOrFail($id);
            $layout->draft = $version->sections;
        });
    }

    /** @return array<string,mixed> */
    public function resetDraft(int $revision): array
    {
        $this->authorizeTarget();

        return $this->change($revision, function (VisualLayout $layout): void {
            $layout->draft = VisualSections::defaults($this->target);
        });
    }

    /** @return array<string,string> */
    public function storeImage(): array
    {
        $this->authorizeTarget();

        $image = $this->visualImage;
        $this->visualImage = null;

        $validation = Validator::make(['visualImage' => $image], [
            'visualImage' => ['required', 'image', 'max:8192', new RealMimeTypeRule(['image/jpeg', 'image/png', 'image/webp'])],
        ]);
        if ($validation->fails() || ! $image instanceof TemporaryUploadedFile) {
            return ['error' => 'En fazla 8 MB boyutunda JPG, PNG veya WebP yükleyin.'];
        }

        $extension = match ($image->getMimeType()) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => null,
        };

        if ($extension === null) {
            return ['error' => 'Görsel biçimi desteklenmiyor.'];
        }

        $path = $image->storePubliclyAs('visual-layouts', str()->random(40).'.'.$extension, 'public');

        return is_string($path) ? ['path' => $path] : ['error' => 'Görsel kaydedilemedi.'];
    }

    /**
     * @param  callable(VisualLayout): void  $change
     * @return array<string,mixed>
     */
    private function change(int $revision, callable $change): array
    {
        return DB::transaction(function () use ($revision, $change): array {
            VisualLayout::query()->insertOrIgnore([
                'target' => $this->target,
                'revision' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $layout = VisualLayout::query()->where('target', $this->target)->lockForUpdate()->firstOrFail();
            if ($layout->revision !== $revision) {
                return ['error' => 'Bu sayfa başka bir oturumda değiştirildi. En güncel taslağı almak için sayfayı yenileyin.'];
            }

            $change($layout);
            if ($layout->isDirty()) {
                $layout->revision++;
                $layout->save();
            }

            return $this->state($layout);
        });
    }

    private function layout(): ?VisualLayout
    {
        return VisualLayout::query()->where('target', $this->target)->first();
    }

    /** @return array<string,mixed> */
    private function state(?VisualLayout $layout): array
    {
        $versions = $layout?->versions()->latest('id')->get();

        return [
            'revision' => $layout->revision ?? 0,
            'sections' => $layout->draft ?? $layout->published ?? VisualSections::defaults($this->target),
            'hasDraft' => $layout?->draft !== null,
            'versions' => $versions?->map(fn (VisualLayoutVersion $version): array => [
                'id' => $version->getKey(),
                'label' => $version->user_id === null ? 'Başlangıç düzeni' : $version->created_at->timezone('Europe/Istanbul')->format('d.m.Y H:i:s'),
            ])->all() ?? [],
        ];
    }

    private function authorizeTarget(string $ability = 'update'): User
    {
        $user = $this->user();
        abort_unless(VisualSections::allows($user, $this->target, $ability), 403);

        return $user;
    }

    private function user(): User
    {
        $user = Auth::user();
        abort_unless($user instanceof User && $user->canAccessPanel(Filament::getPanel('panel')), 403);

        return $user;
    }
}
