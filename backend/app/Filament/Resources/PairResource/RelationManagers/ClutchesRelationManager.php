<?php

declare(strict_types=1);

namespace App\Filament\Resources\PairResource\RelationManagers;

use App\Enums\ClutchStatus;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ClutchesRelationManager extends RelationManager
{
    protected static string $relationship = 'clutches';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\DatePicker::make('laid_on')->required()->maxDate(now()),
                Forms\Components\TextInput::make('egg_count')->required()->numeric()->minValue(0)->maxValue(30),
                Forms\Components\TextInput::make('hatched_count')->numeric()->minValue(0)->maxValue(30)->default(0),
                Forms\Components\Select::make('status')
                    ->options(collect(ClutchStatus::cases())->mapWithKeys(fn (ClutchStatus $s) => [$s->value => $s->label()]))
                    ->required(),
                Forms\Components\DatePicker::make('hatched_on')->maxDate(now()),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('laid_on')
            ->columns([
                Tables\Columns\TextColumn::make('laid_on')->date()->sortable(),
                Tables\Columns\TextColumn::make('egg_count')->label('Eggs'),
                Tables\Columns\TextColumn::make('hatched_count')->label('Hatched'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (ClutchStatus $state): string => match ($state) {
                        ClutchStatus::Incubating => 'warning',
                        ClutchStatus::Hatched => 'success',
                        ClutchStatus::Abandoned => 'gray',
                        ClutchStatus::Failed => 'danger',
                    })
                    ->formatStateUsing(fn (ClutchStatus $state): string => $state->label()),
                Tables\Columns\TextColumn::make('hatched_on')->date()->toggleable(),
            ])
            ->defaultSort('laid_on', 'desc')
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
