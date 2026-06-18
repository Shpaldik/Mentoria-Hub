<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StudentResource\Pages;
use App\Filament\Resources\StudentResource\RelationManagers\EnrollmentsRelationManager;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StudentResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $navigationGroup = 'People';

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_students');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_people');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_student');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_students');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('messages.admin_student'))
                ->schema([
                    Forms\Components\TextInput::make('name')->label(__('messages.name'))->required()->maxLength(255),
                    Forms\Components\TextInput::make('email')->label(__('messages.email'))->email()->required()->unique(ignoreRecord: true),
                    Forms\Components\TextInput::make('password')
                        ->label(__('messages.password'))
                        ->password()
                        ->required(fn (string $operation) => $operation === 'create')
                        ->dehydrated(fn (?string $state) => filled($state))
                        ->minLength(8),
                    Forms\Components\TextInput::make('grade')->label(__('messages.grade'))->numeric()->minValue(8)->maxValue(11),
                    Forms\Components\TagsInput::make('interests')->label(__('messages.choose_interests'))->separator(',')->columnSpanFull(),
                    Forms\Components\TagsInput::make('subjects')->label(__('messages.choose_subjects'))->separator(',')->columnSpanFull(),
                    Forms\Components\TagsInput::make('goals')->label(__('messages.choose_goals'))->separator(',')->columnSpanFull(),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('messages.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label(__('messages.email'))->searchable(),
                Tables\Columns\TextColumn::make('grade')->label(__('messages.grade'))->sortable(),
                Tables\Columns\TextColumn::make('enrollments_count')->counts('enrollments')->label(__('messages.admin_courses')),
                Tables\Columns\TextColumn::make('lesson_progress_count')->counts('lessonProgress')->label(__('messages.admin_progress_rows')),
            ])
            ->actions([
                Tables\Actions\Action::make('make_teacher')
                    ->label(__('messages.admin_make_teacher'))
                    ->visible(fn () => auth()->user()?->hasRole('admin'))
                    ->requiresConfirmation()
                    ->action(fn (User $record) => $record->syncRoles(['teacher'])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getRelations(): array
    {
        return [EnrollmentsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStudents::route('/'),
            'create' => Pages\CreateStudent::route('/create'),
            'edit' => Pages\EditStudent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'student');
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['teacher', 'admin']);
    }
}
