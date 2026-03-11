<?php

namespace App\Filament\Resources\MediaAssetResource\Pages;

use App\Filament\Resources\MediaAssetResource;
use App\Jobs\ProcessMediaAsset;
use App\Models\MediaAsset;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class CreateMediaAsset extends CreateRecord
{
    protected static string $resource = MediaAssetResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        unset($data['file']);
        
        $data['uuid'] = (string) Str::uuid();
        $data['uploaded_by'] = auth()->id();
        $data['status'] = 'pending';
        $data['disk'] = 'originals';

        $mediaAsset = MediaAsset::create($data);

        ProcessMediaAsset::dispatch($mediaAsset);

        return $mediaAsset;
    }
}
