<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpportunityResource\Pages;
use App\Models\Opportunity;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OpportunityResource extends Resource
{
    protected static ?string $model = Opportunity::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Mentoria';

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_opportunities');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_mentoria');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_opportunity');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_opportunities');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.admin_opportunity'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label(__('messages.admin_title'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Textarea::make('description')
                            ->label(__('messages.admin_description'))
                            ->required()
                            ->rows(5)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('cover_image')
                            ->label(__('messages.admin_cover_image'))
                            ->disk('public')
                            ->directory('opportunities')
                            ->image()
                            ->acceptedFileTypes(['image/*'])
                            ->maxSize(4096)
                            ->dehydrated()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('category')
                            ->label(__('messages.admin_category'))
                            ->options([
                                'Business' => __('messages.categories.Business'),
                                'STEM' => __('messages.categories.STEM'),
                                'Social Impact' => __('messages.categories.Social Impact'),
                                'Finance' => __('messages.categories.Finance'),
                                'Programming' => __('messages.categories.Programming'),
                                'Science' => __('messages.categories.Science'),
                            ])
                            ->required(),
                        Forms\Components\Select::make('format')
                            ->label(__('messages.admin_format'))
                            ->options([
                                'online' => __('messages.formats.online'),
                                'offline' => __('messages.formats.offline'),
                                'hybrid' => __('messages.formats.hybrid'),
                            ])
                            ->required(),
                        Forms\Components\TextInput::make('grade_min')
                            ->label(__('messages.admin_grades'))
                            ->numeric()
                            ->minValue(8)
                            ->maxValue(11)
                            ->required(),
                        Forms\Components\TextInput::make('grade_max')
                            ->label(__('messages.admin_grades'))
                            ->numeric()
                            ->minValue(8)
                            ->maxValue(11)
                            ->required(),
                        Forms\Components\DatePicker::make('deadline')
                            ->label(__('messages.admin_deadline'))
                            ->required(),
                        Forms\Components\TextInput::make('apply_link')
                            ->label(__('messages.admin_apply_link'))
                            ->url()
                            ->required()
                            ->maxLength(255),
                        Forms\Components\Textarea::make('requirements')
                            ->label(__('messages.admin_requirements'))
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Forms\Components\TagsInput::make('tags')
                            ->label(__('messages.admin_tags'))
                            ->separator(',')
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('cover_image_url')
                    ->label(__('messages.admin_image'))
                    ->square(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('messages.admin_title'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('category')
                    ->label(__('messages.admin_category'))
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('format')
                    ->label(__('messages.admin_format'))
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('deadline')
                    ->label(__('messages.admin_deadline'))
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('grades')
                    ->label(__('messages.admin_grades'))
                    ->state(fn (Opportunity $record) => "{$record->grade_min}-{$record->grade_max}"),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->options([
                        'Business' => __('messages.categories.Business'),
                        'STEM' => __('messages.categories.STEM'),
                        'Social Impact' => __('messages.categories.Social Impact'),
                        'Finance' => __('messages.categories.Finance'),
                        'Programming' => __('messages.categories.Programming'),
                        'Science' => __('messages.categories.Science'),
                    ]),
                Tables\Filters\SelectFilter::make('format')
                    ->options([
                        'online' => __('messages.formats.online'),
                        'offline' => __('messages.formats.offline'),
                        'hybrid' => __('messages.formats.hybrid'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOpportunities::route('/'),
            'create' => Pages\CreateOpportunity::route('/create'),
            'edit' => Pages\EditOpportunity::route('/{record}/edit'),
        ];
    }
}
