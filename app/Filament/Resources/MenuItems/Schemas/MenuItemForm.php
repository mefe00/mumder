<?php

namespace App\Filament\Resources\MenuItems\Schemas;

use App\Enums\ButtonStyle;
use App\Enums\MenuLocation;
use App\Models\MenuItem;
use App\Models\Page;
use App\Rules\SafeUrlRule;
use BackedEnum;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class MenuItemForm
{
    public static function configure(Schema $schema): Schema
    {
        $target = static fn (Get $get): ?string => self::value($get('target_type'));

        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        Select::make('location')
                            ->label('Konum')
                            ->options(MenuLocation::class)
                            ->default(MenuLocation::Header->value)
                            ->required()
                            ->live()
                            ->native(false)
                            ->afterStateUpdated(fn (Set $set) => $set('parent_id', null)),
                        Select::make('parent_id')
                            ->label('Üst öğe')
                            ->helperText('Boş bırakılırsa en üst seviyede görünür. Üst menü en fazla üç, alt menü (footer) en fazla iki seviye olabilir.')
                            ->options(fn (Get $get, ?Model $record): array => self::parentOptions(self::value($get('location')), $record))
                            ->searchable()
                            ->native(false),
                        TextInput::make('label')
                            ->label('Etiket')
                            ->required()
                            ->maxLength(80),
                        Textarea::make('description')
                            ->label('Açıklama')
                            ->helperText('Mega menüde başlığın yanında görünür. Yalnız alt menüsü olan üst düzey öğelerde kullanılır.')
                            ->maxLength(200)
                            ->rows(2),
                    ]),
                Section::make('Hedef')
                    ->schema([
                        // Not stored: picks which of page_id / url is used. Only the chosen one is saved, the other is cleared.
                        Select::make('target_type')
                            ->label('Hedef türü')
                            ->options(['page' => 'Sayfa', 'link' => 'Bağlantı'])
                            ->default('page')
                            ->required()
                            ->live()
                            ->native(false)
                            ->dehydrated(false)
                            ->afterStateHydrated(function (Select $component, ?Model $record): void {
                                if ($record instanceof MenuItem) {
                                    $component->state($record->page_id !== null ? 'page' : 'link');
                                }
                            }),
                        Select::make('page_id')
                            ->label('Sayfa')
                            ->options(fn (): array => self::pageOptions())
                            ->searchable()
                            ->native(false)
                            // Hidden but still dehydrated (to clear it), so validation must follow visibility itself.
                            ->required(fn (Get $get): bool => $target($get) !== 'link')
                            ->visible(fn (Get $get): bool => $target($get) !== 'link')
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, mixed $state): mixed => $target($get) === 'link' ? null : $state),
                        TextInput::make('url')
                            ->label('Bağlantı')
                            ->helperText('/ ile başlayan site içi yol (örn. /medya/haberler) ya da tam bir bağlantı.')
                            ->maxLength(500)
                            ->required(fn (Get $get): bool => $target($get) === 'link')
                            ->rule(new SafeUrlRule(allowRelative: true), fn (Get $get): bool => $target($get) === 'link')
                            ->visible(fn (Get $get): bool => $target($get) === 'link')
                            ->dehydratedWhenHidden()
                            ->dehydrateStateUsing(fn (Get $get, mixed $state): mixed => $target($get) === 'link' ? $state : null),
                    ]),
                Section::make('Buton')
                    ->description('Buton yalnız üst menünün ilk seviyesinde olabilir.')
                    ->schema([
                        Toggle::make('is_button')
                            ->label('Buton olarak göster')
                            ->live()
                            ->rule(fn (Get $get): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                                if ($value && (self::value($get('location')) !== MenuLocation::Header->value || filled($get('parent_id')))) {
                                    $fail('Buton yalnız üst menünün ilk seviyesinde olabilir.');
                                }
                            }),
                        Select::make('button_style')
                            ->label('Buton stili')
                            ->options(ButtonStyle::class)
                            ->required()
                            ->native(false)
                            ->visible(fn (Get $get): bool => (bool) $get('is_button')),
                    ]),
            ]);
    }

    /**
     * Entries of the location that may take a child: the levels above the menu's deepest one, without the record itself
     * and its descendants, and only where the record (with its own children) still fits the menu's depth.
     * Labelled with the full trail ("Hakkımızda › Biz Kimiz").
     *
     * @return array<int, string>
     */
    public static function parentOptions(?string $location, ?Model $record): array
    {
        if ($location === null) {
            return [];
        }

        $maxLevel = MenuItem::maxLevel(MenuLocation::tryFrom($location) ?? MenuLocation::Header);
        $items = MenuItem::query()->where('location', $location)->ordered()->get(['id', 'parent_id', 'label'])->keyBy('id');

        $excluded = $record instanceof MenuItem ? [$record->getKey(), ...$record->descendantIds()] : [];
        $height = $record instanceof MenuItem ? $record->height() : 1;
        $options = [];

        foreach ($items as $item) {
            $trail = [$item->label];
            $seen = [$item->id];

            for ($parent = $items->get($item->parent_id); $parent !== null && ! in_array($parent->id, $seen, true); $parent = $items->get($parent->parent_id)) {
                array_unshift($trail, $parent->label);
                $seen[] = $parent->id;
            }

            if (in_array($item->id, $excluded, true) || count($trail) + $height > $maxLevel) {
                continue;
            }

            $options[$item->id] = implode(' › ', $trail);
        }

        return $options;
    }

    /**
     * @return array<int, string>
     */
    public static function pageOptions(): array
    {
        return Page::query()->ordered()->get(['id', 'title', 'parent_id', 'slug'])
            ->mapWithKeys(fn (Page $page): array => [$page->id => $page->title.' ('.$page->path().')'])
            ->all();
    }

    private static function value(mixed $state): ?string
    {
        return $state instanceof BackedEnum ? (string) $state->value : (is_string($state) ? $state : null);
    }
}
