<?php

namespace App\Filament\Resources\AlumniStories\Schemas;

use App\Filament\Forms\ImageWithAlt;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use App\Models\AlumniStory;
use App\Models\Alumnus;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class AlumniStoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('Ana')
                    ->schema([
                        Select::make('alumni_id')
                            ->label('Mezun')
                            ->required()
                            ->searchable()
                            ->getSearchResultsUsing(fn (string $search): array => Alumnus::query()
                                ->with('person')
                                ->whereHas('person', fn ($query) => $query->whereNull('deleted_at')->where('name', 'like', '%'.addcslashes($search, '%_\\').'%'))
                                ->limit(50)
                                ->get()
                                ->mapWithKeys(fn (Alumnus $alumnus): array => [$alumnus->getKey() => $alumnus->person->name])
                                ->all())
                            ->getOptionLabelUsing(fn ($value): ?string => Alumnus::withTrashed()->with('person')->find($value)?->person->name)
                            ->rule(fn (?Model $record) => Rule::exists('alumni', 'id')->where(
                                fn ($query) => $query->whereNull('deleted_at')->when(
                                    $record?->getAttribute('alumni_id'),
                                    fn ($query, $current) => $query->orWhere('id', $current),
                                ),
                            )),
                        TextInput::make('title')
                            ->label('Başlık')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('slug')
                            ->label('Bağlantı adı (slug)')
                            ->helperText('Boş bırakılırsa başlıktan otomatik üretilir.')
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(AlumniStory::class, 'slug', ignoreRecord: true),
                        Textarea::make('excerpt')
                            ->label('Özet')
                            ->rows(3)
                            ->maxLength(300),
                        RichEditor::make('body')
                            ->label('Gövde')
                            ->required()
                            ->disableToolbarButtons(['codeBlock', 'attachFiles'])
                            ->columnSpanFull(),
                    ]),
                Section::make('Kapak')
                    ->schema([
                        ImageWithAlt::make(),
                    ]),
                PublishSection::make('alumni_stories'),
                SeoSection::make(),
            ]);
    }
}
