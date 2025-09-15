<?php

namespace App\Filament\Resources\Users\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                
                TextInput::make('phone')
                    ->required()
                    ->maxLength(255),
                
                TextInput::make('email')
                    ->email()
                    ->required()
                    ->maxLength(255),
                
                TextInput::make('password')
                    ->helperText('Minimum 9 characters')
                    ->password()
                    ->required()
                    ->minLength(9)
                    ->maxLength(255),
                
                Select::make('roles')
                    ->label('Role')
                    ->relationship('roles', 'name')
                    ->required(),

                FileUpload::make('photo')
                    ->disk('public')
                    ->required()
                    ->image(),
            ]);
    }
}
