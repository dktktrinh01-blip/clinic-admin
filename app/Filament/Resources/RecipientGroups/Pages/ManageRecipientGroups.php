<?php

namespace App\Filament\Resources\RecipientGroups\Pages;

use App\Filament\Resources\RecipientGroups\RecipientGroupResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageRecipientGroups extends ManageRecords
{
    protected static string $resource = RecipientGroupResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
