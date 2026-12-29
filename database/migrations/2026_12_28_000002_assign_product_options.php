<?php
use App\Models\MenuRecord;
use App\Services\ProductOptions;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        $settings = MenuRecord::find('settings')?->data;
        if (!$settings) return;
        foreach (MenuRecord::where('type', 'product')->get() as $record) {
            $product = $record->data;
            if (array_key_exists('optionGroups', $product)) continue;
            $product['optionGroups'] = ProductOptions::defaults($product, $settings);
            $record->update(['data' => $product]);
        }
    }
    public function down(): void {}
};
