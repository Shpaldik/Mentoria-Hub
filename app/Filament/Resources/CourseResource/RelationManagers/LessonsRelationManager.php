<?php

namespace App\Filament\Resources\CourseResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class LessonsRelationManager extends RelationManager
{
    protected static string $relationship = 'lessons';

    public static function getTitle(\Illuminate\Database\Eloquent\Model $ownerRecord, string $pageClass): string
    {
        return __('messages.admin_lessons');
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label(__('messages.admin_title'))
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Forms\Set $set, ?string $state) => $set('slug', Str::slug($state)))
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('slug')
                    ->label(__('messages.admin_slug'))
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Select::make('module_id')
                    ->label(__('messages.admin_module'))
                    ->relationship('module', 'title', fn ($query) => $query->where('course_id', $this->getOwnerRecord()->id))
                    ->searchable()
                    ->preload()
                    ->placeholder(__('messages.admin_no_module')),
                Forms\Components\TextInput::make('order')
                    ->label(__('messages.admin_order'))
                    ->numeric()
                    ->minValue(1)
                    ->required(),
                Forms\Components\TextInput::make('duration_minutes')
                    ->label(__('messages.duration_minutes'))
                    ->numeric()
                    ->suffix('min'),
                Forms\Components\Toggle::make('is_free')
                    ->label(__('messages.admin_free_preview')),
                Forms\Components\Toggle::make('has_quiz')
                    ->label(__('messages.admin_has_quiz')),
                Forms\Components\TextInput::make('video_url')
                    ->label(__('messages.admin_video_url'))
                    ->url()
                    ->maxLength(255)
                    ->columnSpanFull(),
                Forms\Components\Textarea::make('content')
                    ->label(__('messages.admin_content'))
                    ->required()
                    ->rows(8)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('order')
                    ->label(__('messages.admin_order'))
                    ->sortable(),
                Tables\Columns\TextColumn::make('title')
                    ->label(__('messages.admin_title'))
                    ->searchable()
                    ->wrap(),
                Tables\Columns\IconColumn::make('has_quiz')
                    ->label(__('messages.admin_has_quiz'))
                    ->boolean(),
            ])
            ->defaultSort('order')
            ->filters([
                //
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
            ]);
    }
}
