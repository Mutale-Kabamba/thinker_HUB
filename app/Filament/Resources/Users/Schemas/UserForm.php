<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Models\Course;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('email')
                    ->label('Email address')
                    ->email()
                    ->required(),
                DateTimePicker::make('email_verified_at'),
                TextInput::make('password')
                    ->password()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state)),
                Select::make('role')
                    ->options([
                        'student' => 'Student',
                        'parent' => 'Parent / Guardian',
                        'instructor' => 'Instructor',
                        'blogger' => 'Blogger (Short Blogs)',
                        'researcher' => 'Researcher (Tips & Tricks)',
                        'employer' => 'Employer (Opportunities)',
                        'admin' => 'Admin',
                    ])
                    ->required()
                    ->default('student')
                    ->live(),
                TextInput::make('track')
                    ->required(fn (callable $get): bool => $get('role') === 'student')
                    ->default('Beginner')
                    ->visible(fn (callable $get): bool => $get('role') === 'student'),
                Select::make('gender')
                    ->label('Gender')
                    ->options([
                        'Male' => 'Male',
                        'Female' => 'Female',
                        'Other' => 'Other',
                    ])
                    ->placeholder('Select gender'),
                TextInput::make('nrc_passport')
                    ->label('NRC / Passport Number')
                    ->placeholder('e.g. 123456/11/1 or Passport No.')
                    ->maxLength(50),
                Textarea::make('bio')
                    ->label('Instructor Bio')
                    ->rows(4)
                    ->columnSpanFull()
                    ->visible(fn (callable $get): bool => in_array($get('role'), ['instructor', 'admin'], true)),
                FileUpload::make('signature_path')
                    ->label('Certificate Signature (PNG)')
                    ->disk('public')
                    ->directory('signatures')
                    ->acceptedFileTypes(['image/png'])
                    ->image()
                    ->maxSize(2048)
                    ->helperText('Upload a transparent PNG signature to display on generated course certificates.')
                    ->visible(fn (callable $get): bool => in_array($get('role'), ['instructor', 'admin'], true)),
                Select::make('instructorCourses')
                    ->label('Assigned Instructor Courses')
                    ->relationship('instructorCourses', 'title')
                    ->multiple()
                    ->searchable()
                    ->preload()
                    ->helperText('Courses this user teaches/instructs.')
                    ->visible(fn (callable $get): bool => in_array($get('role'), ['instructor', 'admin'], true)),
                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true)
                    ->helperText('Inactive accounts cannot access workspaces.'),
            ]);
    }
}
