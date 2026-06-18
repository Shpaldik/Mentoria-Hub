<?php

namespace App\Filament\Resources\AssignmentResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class SubmissionsRelationManager extends RelationManager
{
    protected static string $relationship = 'submissions';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('messages.admin_submissions');
    }

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Placeholder::make('student_name')
                ->label(__('messages.admin_student'))
                ->content(fn ($record) => $record?->student?->name ?? '—'),
            Forms\Components\Textarea::make('answer_text')->label(__('messages.admin_answer'))->rows(6)->disabled()->columnSpanFull(),
            Forms\Components\Textarea::make('code')->label(__('messages.admin_starter_code'))->rows(14)->disabled()->columnSpanFull(),
            Forms\Components\TextInput::make('language')->label(__('messages.admin_language'))->disabled(),
            Forms\Components\TextInput::make('runner_status')->label(__('messages.admin_runner'))->disabled(),
            Forms\Components\TextInput::make('passed_tests')->label(__('messages.admin_tests'))->numeric()->disabled(),
            Forms\Components\TextInput::make('total_tests')->label(__('messages.admin_total_tests'))->numeric()->disabled(),
            Forms\Components\Select::make('status')
                ->label(__('messages.admin_status'))
                ->options(['submitted' => __('messages.admin_submitted'), 'reviewed' => __('messages.admin_reviewed')])
                ->required(),
            Forms\Components\TextInput::make('score')->label(__('messages.admin_max_score'))->numeric()->minValue(0)->maxValue(fn ($record) => $record?->assignment?->max_score ?? 100),
            Forms\Components\Textarea::make('feedback')->label(__('messages.admin_feedback'))->rows(4)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('student.name')->label(__('messages.admin_student'))->searchable(),
                Tables\Columns\TextColumn::make('status')->label(__('messages.admin_status'))->badge(),
                Tables\Columns\TextColumn::make('runner_status')->label(__('messages.admin_runner'))->badge()->placeholder('—'),
                Tables\Columns\TextColumn::make('passed_tests')
                    ->label(__('messages.admin_tests'))
                    ->formatStateUsing(fn ($state, $record) => $record->total_tests ? "{$record->passed_tests}/{$record->total_tests}" : '—'),
                Tables\Columns\TextColumn::make('score')->label(__('messages.admin_max_score'))->placeholder('—'),
                Tables\Columns\TextColumn::make('attempts_count')->label(__('messages.admin_attempts_limit'))->placeholder('—'),
                Tables\Columns\TextColumn::make('submitted_at')->label(__('messages.application_submitted_at'))->dateTime()->sortable(),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->defaultSort('submitted_at', 'desc');
    }
}
