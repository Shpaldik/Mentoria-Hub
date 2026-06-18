<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TeacherResource\Pages;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TeacherResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'People';

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_teachers');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_people');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_teacher');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_teachers');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')->label(__('messages.name'))->required()->maxLength(255),
            Forms\Components\TextInput::make('email')->label(__('messages.email'))->email()->required()->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('password')
                ->label(__('messages.password'))
                ->password()
                ->required(fn (string $operation) => $operation === 'create')
                ->dehydrated(fn (?string $state) => filled($state))
                ->minLength(8),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label(__('messages.name'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('email')->label(__('messages.email'))->searchable(),
                Tables\Columns\TextColumn::make('teacher_courses_count')->counts('teacherCourses')->label(__('messages.admin_courses')),
                Tables\Columns\TextColumn::make('created_at')->date()->sortable(),
            ])
            ->actions([
                Tables\Actions\Action::make('make_student')
                    ->label(__('messages.admin_make_student'))
                    ->requiresConfirmation()
                    ->action(fn (User $record) => $record->syncRoles(['student'])),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTeachers::route('/'),
            'create' => Pages\CreateTeacher::route('/create'),
            'edit' => Pages\EditTeacher::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->where('role', 'teacher');
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasRole('admin');
    }
}
