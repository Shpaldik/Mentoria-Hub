<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpportunityApplicationResource\Pages;
use App\Models\OpportunityApplication;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class OpportunityApplicationResource extends Resource
{
    protected static ?string $model = OpportunityApplication::class;

    protected static ?string $navigationIcon = 'heroicon-o-inbox-stack';

    protected static ?string $navigationGroup = 'Mentoria';

    public static function getNavigationLabel(): string
    {
        return __('messages.admin_applications');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('messages.admin_group_mentoria');
    }

    public static function getModelLabel(): string
    {
        return __('messages.admin_application');
    }

    public static function getPluralModelLabel(): string
    {
        return __('messages.admin_applications');
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make(__('messages.admin_application'))
                ->columns(2)
                ->schema([
                    Forms\Components\Select::make('opportunity_id')
                        ->label(__('messages.admin_opportunity'))
                        ->relationship('opportunity', 'title')
                        ->required()
                        ->disabled(),
                    Forms\Components\Select::make('user_id')
                        ->label(__('messages.admin_student'))
                        ->relationship('user', 'name')
                        ->required()
                        ->disabled(),
                    Forms\Components\Select::make('status')
                        ->label(__('messages.admin_status'))
                        ->options([
                            'submitted' => __('messages.application_statuses.submitted'),
                            'reviewing' => __('messages.application_statuses.reviewing'),
                            'accepted' => __('messages.application_statuses.accepted'),
                            'rejected' => __('messages.application_statuses.rejected'),
                        ])
                        ->required(),
                    Forms\Components\TextInput::make('contact_email')
                        ->label(__('messages.admin_contact_email'))
                        ->email()
                        ->required(),
                    Forms\Components\TextInput::make('portfolio_link')
                        ->label(__('messages.admin_portfolio_link'))
                        ->url()
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('motivation')
                        ->label(__('messages.admin_motivation'))
                        ->rows(6)
                        ->required()
                        ->columnSpanFull(),
                    Forms\Components\Textarea::make('experience')
                        ->label(__('messages.admin_experience'))
                        ->rows(5)
                        ->columnSpanFull(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('opportunity.title')
                    ->label(__('messages.admin_opportunity'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('user.name')
                    ->label(__('messages.admin_student'))
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('status')
                    ->label(__('messages.admin_status'))
                    ->badge()
                    ->sortable(),
                Tables\Columns\TextColumn::make('contact_email')
                    ->label(__('messages.admin_contact_email'))
                    ->searchable(),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label(__('messages.application_submitted_at'))
                    ->dateTime()
                    ->sortable(),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options([
                        'submitted' => __('messages.application_statuses.submitted'),
                        'reviewing' => __('messages.application_statuses.reviewing'),
                        'accepted' => __('messages.application_statuses.accepted'),
                        'rejected' => __('messages.application_statuses.rejected'),
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('submitted_at', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOpportunityApplications::route('/'),
            'edit' => Pages\EditOpportunityApplication::route('/{record}/edit'),
        ];
    }

    public static function canViewAny(): bool
    {
        return auth()->check() && auth()->user()->hasRole(['teacher', 'admin']);
    }
}
