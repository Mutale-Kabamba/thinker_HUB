<?php

namespace App\Filament\Contributor\Resources;

use App\Filament\Contributor\Resources\ReceivedApplicationResource\Pages\ListReceivedApplications;
use App\Filament\Resources\HubPosts\Tables\HubApplicationsTable;
use App\Models\HubOpportunityApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use UnitEnum;

class ReceivedApplicationResource extends Resource
{
    protected static ?string $model = HubOpportunityApplication::class;

    protected static ?string $slug = 'received-applications';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInboxStack;

    protected static string|UnitEnum|null $navigationGroup = 'CONTRIBUTIONS';

    protected static ?string $navigationLabel = 'Received Applications';

    protected static ?string $modelLabel = 'Received Application';

    protected static ?string $pluralModelLabel = 'Received Applications';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user && ($user->isEmployer() || $user->isAdmin()));
    }

    public static function shouldRegisterNavigation(): bool
    {
        return static::canAccess();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        if (! static::canAccess()) {
            return null;
        }

        $count = static::getEloquentQuery()
            ->where('status', 'submitted')
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        $query = parent::getEloquentQuery()->with(['post:id,title,slug,author_id']);

        if ($user && ! $user->isAdmin()) {
            $query->whereHas('post', fn (Builder $q): Builder => $q->where('author_id', $user->id));
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return HubApplicationsTable::configure($table, withOpportunityColumn: true);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReceivedApplications::route('/'),
        ];
    }
}
