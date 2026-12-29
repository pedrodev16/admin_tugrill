<?php
namespace App\Services;
class DeliveryService
{
    public function fee(array $catalog, array $location): ?float
    {
        $zones = $catalog['deliveryZones'] ?? [];
        if (!$zones) return (float) $catalog['business']['deliveryFee'];
        [$lat, $lng] = $catalog['business']['coordinates'];
        $a = sin(deg2rad($location[0] - $lat) / 2) ** 2
            + cos(deg2rad($lat)) * cos(deg2rad($location[0])) * sin(deg2rad($location[1] - $lng) / 2) ** 2;
        $distance = 6371 * 2 * asin(sqrt(min(1, max(0, $a))));
        foreach ($zones as $zone) {
            if ($distance <= $zone['radius']) return (float) $zone['fee'];
        }
        return null;
    }
}
