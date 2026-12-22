<?php

declare(strict_types=1);

namespace App\Filament\Resources\Categories\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class CategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')->helperText('English display name.')->required()->maxLength(150),
                TextInput::make('slug')->required()->alphaDash()->maxLength(100)->unique(ignoreRecord: true),
                TextInput::make('icon')->maxLength(100),
                Textarea::make('description')->helperText('English description.')->rows(3)->columnSpanFull(),
            ]);
    }
}
