<?php

namespace App\Filament\Resources;

use App\Filament\Resources\CourseResource\Pages;
use App\Filament\Resources\CourseResource\RelationManagers\LessonsRelationManager;
use App\Models\Course;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class CourseResource extends Resource
{
    protected static ?string $model = Course::class;

    protected static ?string $navigationIcon = 'heroicon-o-academic-cap';

    protected static ?string $navigationGroup = 'Learning';

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_courses');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_learning');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_course');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_courses');
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make(__('messages.admin_course'))
                    ->columns(2)
                    ->schema([
                        Forms\Components\TextInput::make('title')
                            ->label(__('messages.admin_title'))
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state)))
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('slug')
                            ->label(__('messages.admin_slug'))
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true),
                        Forms\Components\Select::make('teacher_id')
                            ->label(__('messages.admin_teacher'))
                            ->relationship('teacher', 'name', fn (Builder $query) => $query->whereIn('role', ['teacher', 'admin']))
                            ->searchable()
                            ->preload()
                            ->visible(fn () => auth()->user()?->hasRole('admin'))
                            ->required(fn () => auth()->user()?->hasRole('admin')),
                        Forms\Components\Textarea::make('description')
                            ->label(__('messages.admin_description'))
                            ->required()
                            ->rows(5)
                            ->columnSpanFull(),
                        Forms\Components\ViewField::make('ai_description_tool')
                            ->view('filament.forms.course-description-ai-tool')
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Forms\Components\Select::make('level')
                            ->label(__('messages.admin_level'))
                            ->options([
                                'Beginner' => __('messages.levels.Beginner'),
                                'Intermediate' => __('messages.levels.Intermediate'),
                                'Advanced' => __('messages.levels.Advanced'),
                            ])
                            ->required(),
                        Forms\Components\Select::make('difficulty_level')
                            ->label(__('messages.admin_difficulty'))
                            ->options([
                                'beginner' => __('messages.levels.Beginner'),
                                'intermediate' => __('messages.levels.Intermediate'),
                                'advanced' => __('messages.levels.Advanced'),
                            ])
                            ->default('beginner')
                            ->required(),
                        Forms\Components\TextInput::make('language')
                            ->label(__('messages.admin_language'))
                            ->default('Русский')
                            ->maxLength(80),
                        Forms\Components\Toggle::make('is_published')
                            ->label(__('messages.admin_published'))
                            ->default(true),
                        Forms\Components\FileUpload::make('cover_image')
                            ->label(__('messages.admin_cover_image'))
                            ->disk('public')
                            ->directory('courses')
                            ->image()
                            ->acceptedFileTypes(['image/*'])
                            ->maxSize(4096)
                            ->dehydrated()
                            ->helperText(__('messages.admin_ai_cover_hint'))
                            ->columnSpanFull(),
                        Forms\Components\ViewField::make('ai_cover_tool')
                            ->view('filament.forms.course-cover-ai-tool')
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        Forms\Components\Hidden::make('ai_generated_image_path')
                            ->dehydrated(),
                        Forms\Components\Hidden::make('cover_preview_url')
                            ->dehydrated(false),
                        Forms\Components\FileUpload::make('materials')
                            ->label(__('messages.admin_course_files'))
                            ->disk('public')
                            ->directory('course-materials')
                            ->multiple()
                            ->downloadable()
                            ->openable()
                            ->reorderable()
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
                Tables\Columns\TextColumn::make('teacher.name')
                    ->label(__('messages.admin_teacher'))
                    ->visible(fn () => auth()->user()?->hasRole('admin'))
                    ->toggleable(),
                Tables\Columns\TextColumn::make('difficulty_label')
                    ->label(__('messages.admin_level'))
                    ->badge(),
                Tables\Columns\IconColumn::make('is_published')
                    ->label(__('messages.admin_published'))
                    ->boolean(),
                Tables\Columns\TextColumn::make('lessons_count')
                    ->counts('lessons')
                    ->label(__('messages.admin_lessons'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('enrollments_count')
                    ->counts('enrollments')
                    ->label(__('messages.admin_students'))
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('difficulty_level')
                    ->options([
                        'beginner' => __('messages.levels.Beginner'),
                        'intermediate' => __('messages.levels.Intermediate'),
                        'advanced' => __('messages.levels.Advanced'),
                    ]),
                Tables\Filters\TernaryFilter::make('is_published')
                    ->label(__('messages.admin_published')),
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
            ->defaultSort('created_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            LessonsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListCourses::route('/'),
            'create' => Pages\CreateCourse::route('/create'),
            'edit' => Pages\EditCourse::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->when(
            ! auth()->user()?->hasRole('admin'),
            fn (Builder $query) => $query->where('teacher_id', auth()->id())
        );
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['teacher', 'admin']);
    }
}
