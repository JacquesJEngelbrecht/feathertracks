<?php

namespace App\Filament\Resources\BirdResource\Pages;

use App\Filament\Resources\BirdResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBird extends EditRecord
{
    protected static string $resource = BirdResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
