<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ModuleResource\Pages;
use App\Models\Module;
use App\Support\CourseStructureOrdering;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ModuleResource extends Resource
{
    protected static ?string $model = Module::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-group';

    protected static ?string $navigationGroup = 'Learning';

    protected static ?int $navigationSort = 2;

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_modules');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_learning');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_module');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_modules');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('course_id')
                ->label(__('messages.admin_course'))
                ->relationship('course', 'title', fn (Builder $query) => $query->when(! auth()->user()?->hasRole('admin'), fn ($q) => $q->where('teacher_id', auth()->id())))
                ->required()
                ->searchable()
                ->preload()
                ->live()
                ->afterStateUpdated(fn (Set $set, ?int $state) => $set('order', CourseStructureOrdering::nextModuleOrder($state))),
            Forms\Components\TextInput::make('title')->label(__('messages.admin_title'))->required()->maxLength(255),
            Forms\Components\TextInput::make('order')->label(__('messages.admin_order'))->numeric()->default(1)->minValue(1)->required(),
            Forms\Components\Textarea::make('description')->label(__('messages.admin_description'))->rows(4)->columnSpanFull(),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('course.title')->label(__('messages.admin_course'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('title')->label(__('messages.admin_title'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('order')->label(__('messages.admin_order'))->sortable(),
                Tables\Columns\TextColumn::make('lessons_count')->counts('lessons')->label(__('messages.admin_lessons')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')->relationship('course', 'title'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])])
            ->defaultSort('order');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListModules::route('/'),
            'create' => Pages\CreateModule::route('/create'),
            'edit' => Pages\EditModule::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->when(! auth()->user()?->hasRole('admin'), fn ($query) => $query->whereHas('course', fn ($q) => $q->where('teacher_id', auth()->id())));
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['teacher', 'admin']);
    }
}
