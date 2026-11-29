<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Enums\DocumentCategory;
use App\Enums\FaqCategory;
use App\Enums\PageFormType;
use App\Enums\PageTemplate;
use App\Enums\RepresentativeScope;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Board;
use App\Models\Page;
use Closure;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PageForm
{
    /**
     * Slugs a page without a parent must not take: they are routes or files of the application itself.
     *
     * @var list<string>
     */
    public const RESERVED_ROOT_SLUGS = [
        'panel', 'panel-dosya', 'onizleme', 'storage', 'medya', 'faaliyetler', 'mezunlar',
        'livewire', 'filament', 'up', 'api', 'sitemap.xml', 'robots.txt',
    ];

    public static function configure(Schema $schema): Schema
    {
        // Structural fields: scholarship-only users see them but cannot change them
        // (disabled, never written; EditPage re-checks on the server).
        $locked = static fn (): bool => PageResource::isScholarshipOnly();
        $written = static fn (): bool => ! PageResource::isScholarshipOnly();
        $template = static fn (Get $get): ?string => self::value($get('template'));

        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255)
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                // An empty slug is generated from the title, so the title must not produce a reserved one.
                                if (blank($get('slug')) && blank($get('parent_id')) && is_string($value)
                                    && in_array(Str::slug($value, '-', 'tr'), self::RESERVED_ROOT_SLUGS, true)) {
                                    $fail('Bu başlıktan üretilecek bağlantı adı site tarafından ayrılmış; bir bağlantı adı yazın ya da başlığı değiştirin.');
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Bağlantı adı (slug)')
                            ->helperText('Boş bırakılırsa başlıktan otomatik üretilir. Sayfa yolu üst sayfaların bağlantı adlarıyla birleşir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(Page::class, 'slug', ignoreRecord: true)
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if (blank($get('parent_id')) && is_string($value) && in_array($value, self::RESERVED_ROOT_SLUGS, true)) {
                                    $fail('Bu bağlantı adı site tarafından ayrılmış; üst sayfası olmayan bir sayfada kullanılamaz.');
                                }
                            })
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('parent_id')
                            ->label('Üst sayfa')
                            ->options(fn (?Model $record): array => self::parentOptions($record))
                            ->searchable()
                            ->native(false)
                            ->rule(fn (?Model $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                                if ($record instanceof Page && filled($value)
                                    && ((int) $value === $record->getKey() || in_array((int) $value, $record->descendantIds(), true))) {
                                    $fail('Bir sayfa kendisinin ya da alt sayfalarının altına taşınamaz.');
                                }
                            })
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template')
                            ->label('Şablon')
                            ->options(PageTemplate::class)
                            ->default(PageTemplate::Default->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template_options.board_id')
                            ->label('Kurul')
                            ->options(fn (): array => Board::query()->ordered()->pluck('name', 'id')->all())
                            ->required()
                            ->searchable()
                            ->native(false)
                            ->visible(fn (Get $get): bool => $template($get) === PageTemplate::Board->value)
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template_options.scope')
                            ->label('Kapsam')
                            ->options(RepresentativeScope::class)
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => $template($get) === PageTemplate::Representatives->value)
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template_options.category')
                            ->label('Belge kategorisi')
                            ->options(DocumentCategory::class)
                            ->helperText('Boş bırakılırsa Logo ve Basın Kiti dışındaki tüm belgeler listelenir.')
                            ->native(false)
                            ->visible(fn (Get $get): bool => $template($get) === PageTemplate::Documents->value)
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template_options.category')
                            ->label('Soru kategorisi')
                            ->options(FaqCategory::class)
                            ->helperText('Boş bırakılırsa bütün sorular listelenir.')
                            ->native(false)
                            ->visible(fn (Get $get): bool => $template($get) === PageTemplate::Faq->value)
                            ->disabled($locked)
                            ->dehydrated($written),
                        Select::make('template_options.form_type')
                            ->label('Form türü')
                            ->options(PageFormType::class)
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => $template($get) === PageTemplate::Form->value)
                            ->disabled($locked)
                            ->dehydrated($written),
                        RichEditor::make('body')
                            ->label('Gövde')
                            ->required(fn (Get $get): bool => in_array($template($get), [null, PageTemplate::Default->value], true))
                            ->helperText('Özel şablonlarda bu metin listenin üstünde gösterilir.')
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
                PublishSection::make('pages'),
                SeoSection::make(),
            ]);
    }

    /**
     * Pages a page may be moved under: every page except itself and its own descendants.
     * Labelled with the full path, so equal titles stay apart.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?Model $record): array
    {
        $pages = Page::withTrashed()->get(['id', 'parent_id', 'slug', 'title'])->keyBy('id');
        $excluded = $record instanceof Page ? [$record->getKey(), ...$record->descendantIds()] : [];

        return $pages
            ->reject(fn (Page $page): bool => in_array($page->id, $excluded, true))
            ->mapWithKeys(function (Page $page) use ($pages): array {
                $slugs = [$page->slug];
                $seen = [$page->id];

                for ($parent = $pages->get($page->parent_id); $parent !== null && ! in_array($parent->id, $seen, true); $parent = $pages->get($parent->parent_id)) {
                    array_unshift($slugs, $parent->slug);
                    $seen[] = $parent->id;
                }

                return [$page->id => '/'.implode('/', $slugs)];
            })
            ->sort()
            ->all();
    }

    private static function value(mixed $state): ?string
    {
        return $state instanceof PageTemplate ? $state->value : (is_string($state) ? $state : null);
    }
}
