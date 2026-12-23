<?php

namespace App\Filament\Resources\PropertyResource\Pages;

use App\Filament\Resources\PropertyResource;
use App\Imports\Wordpress\LiveSync;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Cache;

class ListProperties extends ListRecords
{
    protected static string $resource = PropertyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('syncWordpress')
                ->label('Import from WordPress')
                ->icon('heroicon-o-arrow-down-tray')
                ->color('gray')
                ->modalHeading('Import from the old WordPress site')
                ->modalDescription(function () {
                    try {
                        $s = Cache::remember('wp_sync_summary', 60, fn () => (new LiveSync())->summary());
                    } catch (\Throwable $e) {
                        return 'The WordPress site can\'t be reached from here: ' . $e->getMessage();
                    }
                    return "WordPress has {$s['wp_published']} published properties. {$s['missing']} are not on this site yet; "
                        . "{$s['changed']} were edited in WordPress after they were copied here; "
                        . "{$s['gone']} are no longer published in WordPress.\n\n"
                        . 'New properties are copied with their photos, about 40 per click. Click again until none are left.';
                })
                ->form([
                    \Filament\Forms\Components\Checkbox::make('update')->label('Also update properties edited in WordPress (details only, photos are kept)'),
                    \Filament\Forms\Components\Checkbox::make('unpublish')->label('Unpublish properties no longer published in WordPress (nothing is deleted)'),
                ])
                ->modalSubmitActionLabel('Import')
                ->action(function (array $data) {
                    @set_time_limit(300);
                    try {
                        $sync = new LiveSync();
                        $r = $sync->import($sync->missingIds(), true, 45);
                        $msg = "Added {$r['created']} properties with {$r['images']} photos.";
                        if (!empty($data['update'])) {
                            $u = $sync->import($sync->changedIds(), false, 30);
                            $msg .= " Updated {$u['updated']}.";
                        }
                        if (!empty($data['unpublish'])) {
                            $msg .= ' Unpublished ' . $sync->unpublishGone() . '.';
                        }
                        $left = count($sync->missingIds());
                        Cache::forget('wp_sync_summary');
                        Cache::forget('sitemap_index');
                        Cache::forget('sitemap_locations');
                        Notification::make()
                            ->title($left ? "$msg $left new ones left: click Import again." : "$msg Everything is copied.")
                            ->body($r['failed'] ? count($r['failed']) . ' could not be copied (see the log).' : null)
                            ->color($r['failed'] ? 'warning' : 'success')->persistent()->send();
                    } catch (\Throwable $e) {
                        Notification::make()->title('Import failed')->body($e->getMessage())->danger()->persistent()->send();
                    }
                }),
            Actions\CreateAction::make(),
        ];
    }
}
