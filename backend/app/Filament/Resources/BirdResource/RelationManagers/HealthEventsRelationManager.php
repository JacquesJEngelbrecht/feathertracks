<?php

declare(strict_types=1);

namespace App\Filament\Resources\BirdResource\RelationManagers;

use App\Enums\HealthEventType;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class HealthEventsRelationManager extends RelationManager
{
    protected static string $relationship = 'healthEvents';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('type')
                    ->options(collect(HealthEventType::cases())->mapWithKeys(fn (HealthEventType $t) => [$t->value => $t->label()]))
                    ->required()
                    ->live(),
                Forms\Components\DatePicker::make('occurred_on')->required()->maxDate(now()),
                Forms\Components\TextInput::make('title')->required()->maxLength(255),
                Forms\Components\TextInput::make('vet_name')->maxLength(255),
                Forms\Components\TextInput::make('medication')->maxLength(255),
                Forms\Components\TextInput::make('dosage')->maxLength(255),
                Forms\Components\TextInput::make('weight_grams')
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(100000)
                    ->visible(fn (Forms\Get $get): bool => $get('type') === HealthEventType::Weight->value),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                Tables\Columns\TextColumn::make('occurred_on')->date()->sortable(),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->color(fn (HealthEventType $state): string => match ($state) {
                        HealthEventType::Vaccination => 'success',
                        HealthEventType::Illness => 'danger',
                        HealthEventType::Treatment => 'info',
                        HealthEventType::Injury => 'warning',
                        HealthEventType::Observation => 'gray',
                        HealthEventType::Weight => 'primary',
                    })
                    ->formatStateUsing(fn (HealthEventType $state): string => $state->label()),
                Tables\Columns\TextColumn::make('title')->searchable()->wrap(),
                Tables\Columns\TextColumn::make('vet_name')->label('Vet')->toggleable(),
                Tables\Columns\TextColumn::make('weight_grams')->label('Weight (g)')->toggleable(),
            ])
            ->defaultSort('occurred_on', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('type')
                    ->options(collect(HealthEventType::cases())->mapWithKeys(fn (HealthEventType $t) => [$t->value => $t->label()])),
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
