<?php

namespace App\Filament\Widgets;

use App\Models\MitigationCase;
use App\Services\Dashboard\ReadinessAnalyticsService;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\TableWidget as BaseWidget;

class CriticalMitigationTable extends BaseWidget
{
    use InteractsWithPageFilters;

    protected static ?string $heading = 'Prioritas Mitigasi Aktif (Kritis & Tinggi)';

    protected static ?int $sort = 8;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $enrollmentIds = app(ReadinessAnalyticsService::class)
            ->baseEnrollmentQuery($this->filters ?? [])
            ->notMutatedOut()
            ->pluck('id');

        return $table
            ->poll('60s')
            ->defaultPaginationPageOption(10)
            ->query(
                MitigationCase::query()
                    ->with(['enrollment.pilgrim.district', 'enrollment.kbihu'])
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->whereIn('status', ['OPEN', 'IN_PROGRESS', 'WAITING_JAMAAH'])
                    ->whereIn('severity', ['CRITICAL', 'HIGH'])
                    ->orderByRaw("FIELD(severity, 'CRITICAL', 'HIGH', 'MEDIUM', 'LOW')")
                    ->latest()
            )
            ->columns([
                Tables\Columns\TextColumn::make('severity')
                    ->label('Prioritas')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'CRITICAL' => 'danger',
                        'HIGH' => 'warning',
                        default => 'info',
                    }),
                Tables\Columns\TextColumn::make('enrollment.pilgrim.no_porsi')
                    ->label('No. Porsi')
                    ->searchable()
                    ->copyable(),
                Tables\Columns\TextColumn::make('enrollment.pilgrim.full_name')
                    ->label('Nama Jamaah')
                    ->searchable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('enrollment.kbihu.name')
                    ->label('KBIHU')
                    ->placeholder('-'),
                Tables\Columns\TextColumn::make('rule_code')
                    ->label('Kode')
                    ->badge()
                    ->color('gray'),
                Tables\Columns\TextColumn::make('title')
                    ->label('Permasalahan Mitigasi')
                    ->wrap(),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state) => match ($state) {
                        'OPEN' => 'danger',
                        'IN_PROGRESS' => 'warning',
                        'WAITING_JAMAAH' => 'info',
                        default => 'success',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->icon('heroicon-m-chat-bubble-left-ellipsis')
                    ->color('success')
                    ->visible(fn (MitigationCase $record) => filled($record->enrollment?->pilgrim?->whatsapp_url))
                    ->url(fn (MitigationCase $record) => $record->enrollment->pilgrim->whatsapp_url . '?text=' . urlencode("Assalamu'alaikum Bapak/Ibu {$record->enrollment->pilgrim->full_name} (No. Porsi {$record->enrollment->pilgrim->no_porsi}), mohon tindak lanjut terkait: {$record->title}."))
                    ->openUrlInNewTab(),
            ])
            ->paginated([5, 10, 25]);
    }
}
