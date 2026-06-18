<?php

namespace App\Filament\Resources\StudentResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class EnrollmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'enrollments';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('messages.admin_courses');
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('course_id')
                ->label(__('messages.admin_course'))
                ->relationship('course', 'title', fn (Builder $query) => $query->when(! auth()->user()?->hasRole('admin'), fn ($q) => $q->where('teacher_id', auth()->id())))
                ->required()
                ->searchable()
                ->preload(),
            Forms\Components\TextInput::make('progress')->label(__('messages.admin_progress'))->numeric()->minValue(0)->maxValue(100)->default(0),
            Forms\Components\DateTimePicker::make('started_at')->label(__('messages.admin_started_at'))->default(now()),
            Forms\Components\DateTimePicker::make('completed_at')->label(__('messages.admin_completed_at')),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('course.title')->label(__('messages.admin_course'))->searchable(),
                Tables\Columns\TextColumn::make('progress')->label(__('messages.admin_progress'))->suffix('%'),
                Tables\Columns\TextColumn::make('started_at')->label(__('messages.admin_started_at'))->dateTime(),
                Tables\Columns\TextColumn::make('completed_at')->label(__('messages.admin_completed_at'))->dateTime()->placeholder('—'),
            ])
            ->headerActions([Tables\Actions\CreateAction::make()->mutateFormDataUsing(function (array $data): array {
                $data['started_at'] = $data['started_at'] ?? now();

                return $data;
            })])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()]);
    }
}
