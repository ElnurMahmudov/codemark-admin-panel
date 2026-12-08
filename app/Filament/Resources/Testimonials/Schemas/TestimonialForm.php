<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use App\Filament\Actions\TranslateWithAiAction;
use App\Models\Project;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('author_name')->label('Adı')->required()->maxLength(255),
            Select::make('rating')
                ->label('Reytinq')
                ->options([1 => '1 / 5', 2 => '2 / 5', 3 => '3 / 5', 4 => '4 / 5', 5 => '5 / 5'])
                ->required()
                ->native(false)
                ->rules(['integer', 'between:1,5']),
            Select::make('customer_logo_id')
                ->label('Şirkət')
                ->relationship('company', 'name')
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, $state) {
                    $projectId = $get('project_id');

                    if ($state && $projectId && ! Project::query()->whereKey($projectId)->where('customer_logo_id', $state)->exists()) {
                        $set('project_id', null);

                        Notification::make()->warning()->title('Layihə seçimi təmizləndi')
                            ->body('Əvvəlki layihə seçdiyiniz şirkətə aid deyil.')->send();
                    }
                }),
            Select::make('project_id')
                ->label('Aid olduğu layihə')
                ->helperText('Layihəni boş saxlasanız, rəy seçdiyiniz şirkətin bütün dərc edilmiş layihələrində görünəcək.')
                ->relationship('project', 'title', fn (Builder $query, Get $get) => $query
                    ->when($get('customer_logo_id'), fn (Builder $query, $company) => $query->where('customer_logo_id', $company)))
                ->getOptionLabelFromRecordUsing(fn (Project $project) => $project->getTranslation('title', 'az')." ({$project->project_code})")
                ->searchable(['title', 'project_code'])
                ->preload()
                ->rule(fn (Get $get) => Rule::exists('projects', 'id')
                    ->when($get('customer_logo_id'), fn ($rule, $company) => $rule->where('customer_logo_id', $company)))
                ->validationMessages(['exists' => 'Seçilmiş layihə mövcud olmalı və seçilmiş şirkətə aid olmalıdır.']),
            CuratorPicker::make('avatar_media_id')->label('Profil şəkli')
                ->acceptedFileTypes(['image/*'])->buttonLabel('Şəkil seç'),
            Toggle::make('is_active')->label('Aktiv')->default(true),
            Section::make('Məzmun dilləri')
                ->key('testimonial-content')
                ->headerActions([TranslateWithAiAction::forTestimonial()])
                ->schema([
                    Tabs::make('Rəyin dili')->contained(false)->tabs([
                        self::languageTab('az', 'Azərbaycan (AZ)'),
                        self::languageTab('en', 'English (EN)'),
                        self::languageTab('ru', 'Русский (RU)'),
                    ]),
                ])
                ->columnSpanFull(),
        ])->columns(2);
    }

    private static function languageTab(string $locale, string $label): Tab
    {
        return Tab::make($label)->schema([
            TextInput::make("position.{$locale}")->label('Vəzifəsi')
                ->required($locale === 'az')->maxLength(255),
            Textarea::make("body.{$locale}")->label('Rəyi')->required($locale === 'az')->rows(5),
        ]);
    }
}
