<?php

namespace App\Filament\Resources;

use App\Filament\Resources\LessonResource\Pages;
use App\Filament\Resources\LessonResource\RelationManagers\AssignmentsRelationManager;
use App\Models\Lesson;
use App\Models\Module;
use App\Support\CourseStructureOrdering;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static ?string $navigationGroup = 'Learning';

    protected static ?int $navigationSort = 3;

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_lessons');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_learning');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_lesson');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_lessons');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('messages.admin_lesson'))
                ->schema([
                    Forms\Components\Select::make('course_id')
                        ->label(__('messages.admin_course'))
                        ->relationship('course', 'title', fn (Builder $query) => $query->when(! auth()->user()?->hasRole('admin'), fn ($q) => $q->where('teacher_id', auth()->id())))
                        ->required()
                        ->searchable()
                        ->preload()
                        ->live()
                        ->afterStateUpdated(function (Set $set, ?int $state): void {
                            $set('module_id', null);
                            $set('order', CourseStructureOrdering::nextLessonOrder($state));
                        }),
                    Forms\Components\Select::make('module_id')
                        ->label(__('messages.admin_module'))
                        ->options(fn (Get $get) => $get('course_id')
                            ? Module::where('course_id', $get('course_id'))->orderBy('order')->pluck('title', 'id')
                            : [])
                        ->searchable()
                        ->preload()
                        ->placeholder(__('messages.admin_no_module')),
                    Forms\Components\TextInput::make('title')
                        ->label(__('messages.admin_title'))
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state))),
                    Forms\Components\TextInput::make('slug')->label(__('messages.admin_slug'))->required()->maxLength(255),
                    Forms\Components\Textarea::make('description')->label(__('messages.admin_description'))->rows(3)->columnSpanFull(),
                    Forms\Components\TextInput::make('order')->label(__('messages.admin_order'))->numeric()->default(1)->minValue(1)->required(),
                    Forms\Components\TextInput::make('duration_minutes')->label(__('messages.duration_minutes'))->numeric()->suffix('min'),
                    Forms\Components\Toggle::make('is_free')->label(__('messages.admin_free_preview')),
                    Forms\Components\Toggle::make('has_quiz')->label(__('messages.admin_has_quiz')),
                    Forms\Components\TextInput::make('video_url')->label(__('messages.admin_video_url'))->url()->columnSpanFull(),
                    Forms\Components\Textarea::make('content')->label(__('messages.admin_content'))->rows(5)->required()->columnSpanFull(),
                ])->columns(2),
            Forms\Components\Section::make(__('messages.admin_rich_blocks'))
                ->schema([
                    Forms\Components\Repeater::make('contents')
                        ->relationship()
                        ->mutateRelationshipDataBeforeFillUsing(function (array $data): array {
                            if (($data['type'] ?? null) === 'code') {
                                $data['code_body'] = $data['body'] ?? null;
                            }

                            return $data;
                        })
                        ->mutateRelationshipDataBeforeCreateUsing(fn (array $data): array => self::prepareContentDataForSave($data))
                        ->mutateRelationshipDataBeforeSaveUsing(fn (array $data): array => self::prepareContentDataForSave($data))
                        ->schema([
                            Forms\Components\Select::make('type')
                                ->label(__('messages.admin_type'))
                                ->options([
                                    'youtube' => 'YouTube',
                                    'text' => __('messages.admin_content'),
                                    'image' => __('messages.admin_image'),
                                    'file' => __('messages.admin_course_files'),
                                ])
                                ->required()
                                ->live()
                                ->columnSpanFull(),
                            Forms\Components\TextInput::make('title')->label(__('messages.admin_title'))->maxLength(255)->columnSpanFull(),
                            Forms\Components\TextInput::make('url')->label('URL')->url()->visible(fn (Get $get) => $get('type') === 'youtube')->columnSpanFull(),
                            Forms\Components\RichEditor::make('body')
                                ->label(__('messages.admin_content'))
                                ->fileAttachmentsDisk('public')
                                ->fileAttachmentsDirectory('lesson-rich-content')
                                ->visible(fn (Get $get) => $get('type') === 'text')
                                ->dehydrated(fn (Get $get) => $get('type') === 'text')
                                ->columnSpanFull(),
                            Forms\Components\FileUpload::make('file_path')
                                ->label(__('messages.admin_course_files'))
                                ->disk('public')
                                ->directory('lesson-files')
                                ->downloadable()
                                ->openable()
                                ->visible(fn (Get $get) => in_array($get('type'), ['image', 'file'], true))
                                ->dehydrated(fn (Get $get) => in_array($get('type'), ['image', 'file'], true))
                                ->columnSpanFull(),
                        ])
                        ->orderColumn('order')
                        ->collapsible()
                        ->cloneable()
                        ->defaultItems(0)
                        ->addActionLabel(__('messages.admin_add_content_block'))
                        ->columnSpanFull(),
                ]),
        ]);
    }

    protected static function prepareContentDataForSave(array $data): array
    {
        if (($data['type'] ?? null) === 'code') {
            $data['body'] = $data['code_body'] ?? null;
        }

        unset($data['code_body']);

        return $data;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('order')->label(__('messages.admin_order'))->sortable(),
                Tables\Columns\TextColumn::make('title')->label(__('messages.admin_title'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('course.title')->label(__('messages.admin_course'))->searchable()->sortable(),
                Tables\Columns\TextColumn::make('module.title')->label(__('messages.admin_module'))->placeholder('—'),
                Tables\Columns\TextColumn::make('duration_minutes')->label(__('messages.duration_minutes'))->suffix(' min')->placeholder('—'),
                Tables\Columns\IconColumn::make('is_free')->label(__('messages.admin_free_preview'))->boolean(),
                Tables\Columns\TextColumn::make('contents_count')->counts('contents')->label(__('messages.admin_blocks')),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('course_id')->relationship('course', 'title'),
            ])
            ->actions([Tables\Actions\EditAction::make(), Tables\Actions\DeleteAction::make()])
            ->bulkActions([Tables\Actions\BulkActionGroup::make([Tables\Actions\DeleteBulkAction::make()])])
            ->defaultSort('course_id');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListLessons::route('/'),
            'create' => Pages\CreateLesson::route('/create'),
            'edit' => Pages\EditLesson::route('/{record}/edit'),
        ];
    }

    public static function getRelations(): array
    {
        return [
            AssignmentsRelationManager::class,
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
