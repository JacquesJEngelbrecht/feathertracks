<?php

declare(strict_types=1);

namespace App\Filament\Resources;

use App\Enums\BirdStatus;
use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Filament\Resources\TransferResource\Pages;
use App\Models\Transfer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\DB;

class TransferResource extends Resource
{
    protected static ?string $model = Transfer::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrows-right-left';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('bird_id')
                    ->relationship('bird', 'identifier')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('from_user_id')
                    ->relationship('fromUser', 'email')
                    ->searchable()
                    ->preload()
                    ->required(),
                Forms\Components\Select::make('to_user_id')
                    ->relationship('toUser', 'email')
                    ->searchable()
                    ->preload(),
                Forms\Components\Select::make('type')
                    ->options(collect(TransferType::cases())->mapWithKeys(fn (TransferType $t) => [$t->value => $t->label()]))
                    ->required(),
                Forms\Components\Select::make('status')
                    ->options(collect(TransferStatus::cases())->mapWithKeys(fn (TransferStatus $s) => [$s->value => $s->label()]))
                    ->required(),
                Forms\Components\DatePicker::make('occurred_on')->required()->maxDate(now()),
                Forms\Components\TextInput::make('price_cents')->numeric()->minValue(0),
                Forms\Components\TextInput::make('currency')->maxLength(3),
                Forms\Components\Textarea::make('notes')->columnSpanFull(),
                Forms\Components\DateTimePicker::make('completed_at'),
                Forms\Components\DateTimePicker::make('cancelled_at'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('bird.identifier')
                    ->label('Bird')
                    ->searchable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('fromUser.email')
                    ->label('From')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('toUser.email')
                    ->label('To')
                    ->searchable()
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (TransferType $state): string => $state->label())
                    ->color(fn (TransferType $state): string => match ($state) {
                        TransferType::Sale => 'success',
                        TransferType::Gift => 'info',
                        TransferType::Loan => 'warning',
                        TransferType::Loss => 'gray',
                        TransferType::Death => 'danger',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (TransferStatus $state): string => $state->label())
                    ->color(fn (TransferStatus $state): string => match ($state) {
                        TransferStatus::Pending => 'warning',
                        TransferStatus::Completed => 'success',
                        TransferStatus::Cancelled => 'gray',
                    }),
                Tables\Columns\TextColumn::make('occurred_on')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('price_cents')
                    ->label('Price')
                    ->money(fn (Transfer $record): ?string => $record->currency)
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('completed_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('cancelled_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->options(collect(TransferStatus::cases())->mapWithKeys(fn (TransferStatus $s) => [$s->value => $s->label()])),
                Tables\Filters\SelectFilter::make('type')
                    ->options(collect(TransferType::cases())->mapWithKeys(fn (TransferType $t) => [$t->value => $t->label()])),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Complete')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Transfer $record): bool => $record->status === TransferStatus::Pending)
                    ->authorize(fn (Transfer $record): bool => auth()->user()?->can('complete', $record) ?? false)
                    ->requiresConfirmation()
                    ->action(function (Transfer $record): void {
                        DB::transaction(function () use ($record): void {
                            $bird = $record->bird()->lockForUpdate()->firstOrFail();

                            if ($record->type->requiresRecipient() && $record->to_user_id !== null) {
                                $bird->user_id = $record->to_user_id;
                                $bird->status = BirdStatus::Alive;
                            } elseif ($record->type === TransferType::Loss) {
                                $bird->status = BirdStatus::Lost;
                            } elseif ($record->type === TransferType::Death) {
                                $bird->status = BirdStatus::Deceased;
                            }
                            $bird->save();

                            $record->status = TransferStatus::Completed;
                            $record->completed_at = now();
                            $record->save();
                        });
                    }),
                Tables\Actions\Action::make('cancel')
                    ->label('Cancel')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn (Transfer $record): bool => $record->status === TransferStatus::Pending)
                    ->authorize(fn (Transfer $record): bool => auth()->user()?->can('cancel', $record) ?? false)
                    ->requiresConfirmation()
                    ->action(function (Transfer $record): void {
                        $record->status = TransferStatus::Cancelled;
                        $record->cancelled_at = now();
                        $record->save();
                    }),
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * @return Builder<Transfer>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTransfers::route('/'),
            'create' => Pages\CreateTransfer::route('/create'),
            'edit' => Pages\EditTransfer::route('/{record}/edit'),
        ];
    }
}
