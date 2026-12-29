<?php

namespace App\Services;

use App\Models\MenuRecord;
use Carbon\CarbonImmutable;

class MenuService
{
    public function catalog(): array
    {
        $settings = MenuRecord::findOrFail('settings')->data;
        $products = MenuRecord::where('type', 'product')->orderBy('key')->get()
            ->map(fn ($record) => $record->data)
            ->filter(fn ($product) => $product['available'] ?? true)
            ->values()->all();
        $settings['products'] = $products;
        $settings['open'] = $this->isOpen($settings['hours'], $settings['business']['timezone']);
        $settings['rateCurrent'] = ($settings['business']['rateDate'] ?? null) === CarbonImmutable::now($settings['business']['timezone'])->toDateString();
        return $settings;
    }

    public function isOpen(array $hours, string $timezone): bool
    {
        $now = CarbonImmutable::now($timezone);
        $day = (string) $now->dayOfWeekIso;
        $previous = (string) $now->subDay()->dayOfWeekIso;
        $time = $now->format('H:i');
        $today = $hours[$day] ?? null;
        $yesterday = $hours[$previous] ?? null;
        if ($yesterday && $yesterday['enabled'] && $yesterday['close'] <= $yesterday['open'] && $time < $yesterday['close']) {
            return true;
        }
        if (!$today || !$today['enabled']) return false;
        return $today['close'] <= $today['open']
            ? $time >= $today['open']
            : $time >= $today['open'] && $time < $today['close'];
    }
}
