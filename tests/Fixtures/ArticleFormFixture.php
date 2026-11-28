<?php

namespace Tests\Fixtures;

use App\Filament\Forms\ImageWithAlt;
use App\Filament\Forms\PublishSection;
use App\Filament\Forms\SeoSection;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Livewire\Component;

/**
 * Test-only Livewire component that mounts the shared form building blocks.
 */
class ArticleFormFixture extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                ImageWithAlt::make(),
                PublishSection::make('posts'),
                SeoSection::make(),
            ])
            ->model(Article::class)
            ->statePath('data');
    }

    public function submit(): void
    {
        $this->form->getState();
    }

    public function render(): string
    {
        return '<div>{{ $this->form }}</div>';
    }
}
