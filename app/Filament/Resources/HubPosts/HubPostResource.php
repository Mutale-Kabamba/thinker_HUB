<?php

namespace App\Filament\Resources\HubPosts;

use App\Filament\Resources\HubPosts\Pages\CreateHubPost;
use App\Filament\Resources\HubPosts\Pages\EditHubPost;
use App\Filament\Resources\HubPosts\Pages\ListHubPosts;
use App\Filament\Resources\HubPosts\Pages\ManageHubApplications;
use App\Filament\Resources\HubPosts\Schemas\HubPostForm;
use App\Filament\Resources\HubPosts\Tables\HubPostsTable;
use App\Models\HubPost;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class HubPostResource extends Resource
{
    protected static ?string $model = HubPost::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static string|UnitEnum|null $navigationGroup = 'COMMUNITY & SYSTEM';

    protected static ?string $navigationLabel = 'Knowledge Hub';

    protected static ?int $navigationSort = 2;

    /**
     * Contributor posts waiting for admin approval (they stay hidden until approved).
     */
    public static function pendingApprovalCount(): int
    {
        return HubPost::query()
            ->where('is_published', false)
            ->whereHas('author', fn ($q) => $q->where('role', '!=', 'admin'))
            ->count();
    }

    public static function getNavigationBadge(): ?string
    {
        if (! (auth()->user()?->isAdmin() ?? false)) {
            return null;
        }

        $count = static::pendingApprovalCount();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Awaiting approval';
    }

    public static function form(Schema $schema): Schema
    {
        return HubPostForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return HubPostsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListHubPosts::route('/'),
            'create' => CreateHubPost::route('/create'),
            'edit' => EditHubPost::route('/{record}/edit'),
            'applications' => ManageHubApplications::route('/{record}/applications'),
        ];
    }
}
