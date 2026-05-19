<?php

declare(strict_types=1);

namespace App\Filament\Widgets;

use App\Enums\TransferStatus;
use App\Enums\TransferType;
use App\Models\Transfer;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Contracts\Database\Eloquent\Builder;

class RecentTransfers extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Recent transfers';

    public function table(Table $table): Table
    {
        return $table
            ->query(fn (): Builder => Transfer::query()->latest('created_at')->limit(10))
            ->columns([
                Tables\Columns\TextColumn::make('bird.identifier')
                    ->label('Bird')
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('fromUser.email')->label('From'),
                Tables\Columns\TextColumn::make('toUser.email')->label('To')->placeholder('—'),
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
                Tables\Columns\TextColumn::make('occurred_on')->date(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->since(),
            ])
            ->paginated(false);
    }
}
