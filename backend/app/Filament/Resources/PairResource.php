<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\BirdSex;
use App\Enums\PairStatus;
use App\Filament\Resources\PairResource\Pages;
use App\Filament\Resources\PairResource\RelationManagers\ClutchesRelationManager;
use App\Models\Pair;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PairResource extends Resource
{
    protected static ?string $model = Pair::class;

    protected static ?string $navigationIcon = 'heroicon-o-heart';

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('owner', 'email')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                Forms\Components\TextInput::make('name')->maxLength(255),
                Forms\Components\Select::make('male_bird_id')
                    ->relationship(
                        'maleBird',
                        'identifier',
                        fn (Builder $query, Forms\Get $get) => $query
                            ->where('sex', BirdSex::Male->value)
                            ->where('user_id', $get('user_id')),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('female_bird_id')
                    ->relationship(
                        'femaleBird',
                        'identifier',
                        fn (Builder $query, Forms\Get $get) => $query
                            ->where('sex', BirdSex::Female->value)
                            ->where('user_id', $get('user_id')),
                    )
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options(collect(PairStatus::cases())->mapWithKeys(fn (PairStatus $s) => [$s->value => $s->label()]))
                    ->required(),
                Forms\Components\DatePicker::make('started_on')->maxDate(now()),
                Forms\Components\DatePicker::make('ended_on'),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('owner.email')->label('Owner')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('maleBird.identifier')->label('Male'),
                Tables\Columns\TextColumn::make('femaleBird.identifier')->label('Female'),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (PairStatus $state): string => match ($state) {
                        PairStatus::Active => 'success',
                        PairStatus::Disbanded => 'gray',
                    })
                    ->formatStateUsing(fn (PairStatus $state): string => $state->label()),
                Tables\Columns\TextColumn::make('clutches_count')->counts('clutches')->label('Clutches'),
                Tables\Columns\TextColumn::make('started_on')->date()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('ended_on')->date()->sortable()->toggleable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(PairStatus::cases())->mapWithKeys(fn (PairStatus $s) => [$s->value => $s->label()])),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return Builder<Pair>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    /**
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [
            ClutchesRelationManager::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPairs::route('/'),
            'create' => Pages\CreatePair::route('/create'),
            'edit' => Pages\EditPair::route('/{record}/edit'),
        ];
    }
}
