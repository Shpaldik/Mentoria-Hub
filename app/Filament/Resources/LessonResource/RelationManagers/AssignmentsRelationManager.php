<?php

namespace App\Filament\Resources\LessonResource\RelationManagers;

use App\Services\CodeRunner\CodeRunnerService;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class AssignmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'assignments';

    protected static ?string $title = 'Lesson tasks and homework';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('messages.admin_assignments');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.admin_placement'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label(__('messages.admin_title'))
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('type')
                            ->label(__('messages.admin_type'))
                            ->helperText(__('messages.admin_code_type_hint'))
                            ->options([
                                'text' => __('messages.admin_text_file_answer'),
                                'code' => __('messages.admin_code_auto_check'),
                            ])
                            ->default('text')
                            ->required()
                            ->live(),
                        Forms\Components\Select::make('placement')
                            ->label(__('messages.admin_placement'))
                            ->helperText(__('messages.admin_placement_hint'))
                            ->options([
                                'lesson' => __('messages.admin_lesson_practice'),
                                'homework' => __('messages.admin_homework'),
                                'checkpoint' => __('messages.admin_checkpoint'),
                                'project' => __('messages.admin_project'),
                            ])
                            ->default('lesson')
                            ->required(),
                        Forms\Components\TextInput::make('max_score')
                            ->label(__('messages.admin_max_score'))
                            ->numeric()
                            ->default(100)
                            ->required(),
                        Forms\Components\DateTimePicker::make('due_at')->label(__('messages.admin_due_at')),
                        Forms\Components\TextInput::make('order')
                            ->label(__('messages.admin_order'))
                            ->numeric()
                            ->default(1),
                        Forms\Components\Toggle::make('is_published')
                            ->label(__('messages.admin_published'))
                            ->default(true),
                        Forms\Components\RichEditor::make('description')
                            ->label(__('messages.admin_description'))
                            ->fileAttachmentsDisk('public')
                            ->fileAttachmentsDirectory('assignment-rich-content')
                            ->columnSpanFull(),
                    ]),
                Forms\Components\Section::make(__('messages.admin_code_runner'))
                    ->description(__('messages.admin_code_runner_hint'))
                    ->visible(fn (Get $get) => $get('type') === 'code')
                    ->columns(2)
                    ->schema([
                        Forms\Components\Select::make('code_language')
                            ->label(__('messages.admin_language'))
                            ->options(CodeRunnerService::languageLabels())
                            ->default('python')
                            ->required(fn (Get $get) => $get('type') === 'code'),
                        Forms\Components\TextInput::make('attempts_limit')
                            ->label(__('messages.admin_attempts_limit'))
                            ->numeric()
                            ->minValue(1)
                            ->placeholder(__('messages.admin_unlimited')),
                        Forms\Components\TextInput::make('time_limit_ms')
                            ->label(__('messages.admin_time_limit'))
                            ->numeric()
                            ->default(2000)
                            ->minValue(500)
                            ->suffix('ms'),
                        Forms\Components\Select::make('compare_mode')
                            ->label(__('messages.admin_compare_mode'))
                            ->options([
                                'trim' => __('messages.admin_compare_trim'),
                                'exact' => __('messages.admin_compare_exact'),
                            ])
                            ->default('trim'),
                        Forms\Components\Textarea::make('starter_code')
                            ->label(__('messages.admin_starter_code'))
                            ->rows(12)
                            ->columnSpanFull(),
                        Forms\Components\Repeater::make('codeTests')
                            ->label(__('messages.admin_tests'))
                            ->relationship()
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label(__('messages.name'))
                                    ->placeholder(__('messages.admin_sample_1'))
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('points')
                                    ->label(__('messages.admin_max_score'))
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(1),
                                Forms\Components\Toggle::make('is_hidden')
                                    ->label(__('messages.admin_hidden_test'))
                                    ->default(false),
                                Forms\Components\Textarea::make('input')
                                    ->label(__('messages.admin_input'))
                                    ->rows(4)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('expected_output')
                                    ->label(__('messages.admin_expected_output'))
                                    ->required()
                                    ->rows(4)
                                    ->columnSpanFull(),
                            ])
                            ->orderColumn('order')
                            ->columns(3)
                            ->collapsible()
                            ->cloneable()
                            ->defaultItems(2)
                            ->addActionLabel(__('messages.admin_add_test'))
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order')->label(__('messages.admin_order'))->sortable(),
                Tables\Columns\TextColumn::make('title')->label(__('messages.admin_title'))->searchable()->wrap(),
                Tables\Columns\TextColumn::make('type')
                    ->label(__('messages.admin_type'))
                    ->badge(),
                Tables\Columns\TextColumn::make('placement')
                    ->label(__('messages.admin_placement'))
                    ->badge(),
                Tables\Columns\TextColumn::make('code_language')
                    ->label(__('messages.admin_language'))
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('code_tests_count')
                    ->counts('codeTests')
                    ->label(__('messages.admin_tests')),
                Tables\Columns\TextColumn::make('submissions_count')
                    ->counts('submissions')
                    ->label(__('messages.admin_submissions')),
                Tables\Columns\IconColumn::make('is_published')
                    ->label(__('messages.admin_published'))
                    ->boolean(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('order');
    }
}
