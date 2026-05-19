<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\BirdSex;
use App\Enums\BirdStatus;
use App\Filament\Resources\BirdResource\Pages;
use App\Filament\Resources\BirdResource\RelationManagers\HealthEventsRelationManager;
use App\Models\Bird;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BirdResource extends Resource
{
    protected static ?string $model = Bird::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $recordTitleAttribute = 'identifier';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('user_id')
                    ->relationship('owner', 'email')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('species_id')
                    ->relationship('species', 'common_name')
                    ->searchable()
                    ->preload()
                    ->required()
                    ->live(),
                Forms\Components\Select::make('mutation_id')
                    ->relationship(
                        'mutation',
                        'name',
                        fn (Builder $query, Forms\Get $get) => $query->where('species_id', $get('species_id')),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Forms\Components\Select::make('father_id')
                    ->label('Father')
                    ->relationship(
                        'father',
                        'identifier',
                        fn (Builder $query, Forms\Get $get) => $query
                            ->where('sex', BirdSex::Male->value)
                            ->when($get('user_id'), fn ($q, $uid) => $q->where('user_id', $uid)),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Forms\Components\Select::make('mother_id')
                    ->label('Mother')
                    ->relationship(
                        'mother',
                        'identifier',
                        fn (Builder $query, Forms\Get $get) => $query
                            ->where('sex', BirdSex::Female->value)
                            ->when($get('user_id'), fn ($q, $uid) => $q->where('user_id', $uid)),
                    )
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Forms\Components\Select::make('clutch_id')
                    ->label('Hatched from clutch')
                    ->relationship('clutch', 'laid_on')
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Forms\Components\TextInput::make('identifier')
                    ->maxLength(255),
                Forms\Components\Select::make('sex')
                    ->options(collect(BirdSex::cases())->mapWithKeys(fn (BirdSex $s) => [$s->value => $s->label()]))
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options(collect(BirdStatus::cases())->mapWithKeys(fn (BirdStatus $s) => [$s->value => $s->label()]))
                    ->required(),
                Forms\Components\DatePicker::make('hatched_on')
                    ->maxDate(now()),
                Forms\Components\Textarea::make('notes')
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('identifier')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('owner.email')->label('Owner')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('species.common_name')->label('Species')->sortable(),
                Tables\Columns\TextColumn::make('mutation.name')->label('Mutation')->toggleable(),
                Tables\Columns\TextColumn::make('father.identifier')->label('Father')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('mother.identifier')->label('Mother')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('sex')
                    ->badge()
                    ->formatStateUsing(fn (BirdSex $state): string => $state->label()),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (BirdStatus $state): string => match ($state) {
                        BirdStatus::Alive => 'success',
                        BirdStatus::Sold => 'info',
                        BirdStatus::Deceased => 'danger',
                        BirdStatus::Lost => 'warning',
                    })
                    ->formatStateUsing(fn (BirdStatus $state): string => $state->label()),
                Tables\Columns\TextColumn::make('hatched_on')->date()->sortable()->toggleable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(BirdStatus::cases())->mapWithKeys(fn (BirdStatus $s) => [$s->value => $s->label()])),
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
     * @return Builder<Bird>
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
            HealthEventsRelationManager::class,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBirds::route('/'),
            'create' => Pages\CreateBird::route('/create'),
            'edit' => Pages\EditBird::route('/{record}/edit'),
        ];
    }
}
