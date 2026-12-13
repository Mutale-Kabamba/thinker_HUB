<?php

namespace App\Filament\Resources\ResourceComments\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ResourceCommentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with(['user', 'commentable', 'parent']))
            ->columns([
                TextColumn::make('author_name')
                    ->label('Author')
                    ->getStateUsing(fn ($record): string => $record->author_name)
                    ->description(fn ($record): ?string => $record->isGuest()
                        ? trim('Guest ' . ($record->guest_email ? '· ' . $record->guest_email : ''))
                        : null)
                    ->searchable(query: fn ($query, string $search) => $query->where(fn ($q) => $q
                        ->where('guest_name', 'like', "%{$search}%")
                        ->orWhere('guest_email', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%")))),
                TextColumn::make('body')
                    ->label('Comment')
                    ->wrap()
                    ->limit(120)
                    ->searchable(),
                TextColumn::make('commentable_type')
                    ->label('On')
                    ->formatStateUsing(fn (?string $state): string => match (class_basename((string) $state)) {
                        'ResourceVideo' => 'Video',
                        'LearningMaterial' => 'Lesson',
                        'Opportunity' => 'Opportunity',
                        'HubPost' => 'Hub Post',
                        default => class_basename((string) $state),
                    })
                    ->badge(),
                TextColumn::make('parent_id')
                    ->label('Type')
                    ->formatStateUsing(fn ($state): string => $state ? 'Reply' : 'Comment')
                    ->badge()
                    ->color(fn ($state): string => $state ? 'gray' : 'info'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('commentable_type')
                    ->label('Resource type')
                    ->options([
                        \App\Models\ResourceVideo::class => 'Video',
                        \App\Models\LearningMaterial::class => 'Lesson',
                        \App\Models\Opportunity::class => 'Opportunity',
                        \App\Models\HubPost::class => 'Hub Post',
                    ]),
            ])
            ->recordActions([
                \Filament\Actions\ActionGroup::make([
                    DeleteAction::make()
                        ->icon('heroicon-m-trash'),
                ])
                    ->icon('heroicon-m-ellipsis-vertical')
                    ->color('gray'),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
