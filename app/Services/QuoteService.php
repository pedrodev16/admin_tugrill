<?php
namespace App\Services;
use Illuminate\Validation\ValidationException;
class QuoteService
{
    public function __construct(private MenuService $menu, private DeliveryService $delivery) {}
    public function quote(array $order): array
    {
        $catalog = $this->menu->catalog();
        if (!in_array($order['payment'], $catalog['payments'], true)) $this->invalid('Método de pago no disponible.');
        if ($order['mode'] === 'Delivery') {
            $p = $order['location'] ?? null;
            if (!$p || abs($p[0]) > 90 || abs($p[1]) > 180) $this->invalid('Selecciona una ubicación válida.');
        }
        $products = collect($catalog['products'])->keyBy('id');
        $subtotal = 0;
        $lines = [];
        foreach ($order['items'] as $item) {
            foreach (['sauces', 'extras', 'exclusions'] as $group) {
                if (count($item[$group]) !== count(array_unique($item[$group]))) $this->invalid('Hay opciones repetidas.');
            }
            $product = $products->get($item['id']);
            if (!$product) $this->invalid('Un producto ya no está disponible.');
            $allowed = $product['optionGroups'] ?? [];
            $sizes = $allowed['sizes'] ?? [];
            $size = $item['size'] ? collect($catalog['sizes'])->firstWhere('name', $item['size']) : null;
            if (($sizes && (!$size || !in_array($item['size'], $sizes, true))) || (!$sizes && $item['size']))
                $this->invalid('Tamaño no disponible para este producto.');
            $price = $product['price'] + ($size['price'] ?? 0);
            foreach (['sauces', 'extras'] as $group) {
                $options = collect($catalog[$group])->keyBy('name');
                foreach ($item[$group] as $name) {
                    if (!$options->has($name) || !in_array($name, $allowed[$group] ?? [], true))
                        $this->invalid('Una opción no está disponible para este producto.');
                    $price += $options[$name]['price'];
                }
            }
            foreach ($item['exclusions'] as $name) {
                if (!in_array($name, $catalog['exclusions'], true) || !in_array($name, $allowed['exclusions'] ?? [], true))
                    $this->invalid('Una exclusión no está disponible para este producto.');
            }
            $amount = round($price * $item['quantity'], 2);
            $subtotal += $amount;
            $lines[] = ['name' => $product['name'], 'quantity' => $item['quantity'], 'options' => array_values(array_filter(array_merge([$item['size']], $item['sauces'], $item['extras'], $item['exclusions']))), 'amount' => $amount];
        }
        $fee = $order['mode'] === 'Delivery' ? $this->delivery->fee($catalog, $order['location']) : 0;
        if ($fee === null) $this->invalid('La ubicación está fuera de las zonas de envío.');
        $total = round($subtotal + $fee, 2);
        $rate = $catalog['business']['exchangeRate'];
        $local = $catalog['rateCurrent'] ? round($total * $rate, 2) : null;
        $text = ["*Pedido ".$catalog['business']['name']."*"];
        foreach ($lines as $line) {
            $text[] = $line['quantity'].' × '.$line['name'].' — $'.number_format($line['amount'], 2, '.', '');
            $text[] = implode(', ', $line['options']);
        }
        $text[] = 'Modalidad: '.$order['mode'];
        $text[] = 'Pago: '.$order['payment'];
        $text[] = 'Subtotal: $'.number_format($subtotal, 2, '.', '');
        $text[] = 'Envío: $'.number_format($fee, 2, '.', '');
        $text[] = 'Total: $'.number_format($total, 2, '.', '');
        if ($local !== null) {
            $text[] = 'Equivalente: '.number_format($local, 2, '.', '').' '.$catalog['business']['currency'];
            $text[] = 'Tasa: '.$rate;
        } else {
            $text[] = 'Conversión pendiente de la tasa del día.';
        }
        if (!$catalog['open']) $text[] = 'Solicitud fuera del horario de apertura, pendiente de confirmación.';
        if ($order['mode'] === 'Delivery') $text[] = 'Ubicación: https://www.google.com/maps?q='.$order['location'][0].','.$order['location'][1];
        $text[] = 'Por favor, confirma disponibilidad.';
        return ['lines' => $lines, 'subtotal' => round($subtotal, 2), 'deliveryFee' => $fee, 'total' => $total, 'localTotal' => $local, 'rate' => $catalog['rateCurrent'] ? $rate : null, 'currency' => $catalog['business']['currency'], 'open' => $catalog['open'], 'message' => implode("\n", $text), 'whatsapp' => $catalog['business']['whatsapp']];
    }
    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['order' => $message]);
    }
}
