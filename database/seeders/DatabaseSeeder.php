<?php
namespace Database\Seeders;
use App\Models\MenuRecord;
use App\Services\ProductOptions;
use Illuminate\Database\Seeder;
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $menu = json_decode(file_get_contents(database_path('data/menu.json')), true, 512, JSON_THROW_ON_ERROR);
        foreach ($menu['products'] as $product) {
            $product['available'] = true;
            $product['optionGroups'] = ProductOptions::defaults($product, $menu);
            MenuRecord::firstOrCreate(['key' => 'product:'.$product['id']], ['type' => 'product', 'data' => $product]);
        }
        unset($menu['products']);
        $menu['business']['timezone'] = 'America/Caracas';
        $menu['business']['exchangeRate'] = 1;
        $menu['business']['currency'] = 'VES';
        $menu['business']['rateDate'] = null;
        $menu['deliveryZones'] = [];
        $menu['hours'] = [];
        for ($day = 1; $day <= 7; $day++) {
            $menu['hours'][(string) $day] = ['enabled' => true, 'open' => '11:00', 'close' => '22:00'];
        }
        MenuRecord::firstOrCreate(['key' => 'settings'], ['type' => 'settings', 'data' => $menu]);
    }
}
