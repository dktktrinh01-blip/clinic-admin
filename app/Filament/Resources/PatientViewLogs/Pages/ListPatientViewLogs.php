<?php

namespace App\Filament\Resources\PatientViewLogs\Pages;

use App\Filament\Resources\PatientViewLogs\PatientViewLogResource;
use Filament\Resources\Pages\ListRecords;

class ListPatientViewLogs extends ListRecords
{
    protected static string $resource = PatientViewLogResource::class;
}
