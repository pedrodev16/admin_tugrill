<?php
namespace App\Http\Controllers;
use App\Models\MenuRecord;
use App\Services\ProductOptions;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
class AdminController extends Controller
{
    public function loginForm() { return view('login'); }
    public function login(Request $request)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (!Auth::attempt($data)) throw ValidationException::withMessages(['email' => 'Credenciales incorrectas.']);
        $request->session()->regenerate();
        return redirect('/admin');
    }
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/login');
    }
    public function index(MenuService $menu)
    {
        return view('admin', [
            'settings' => MenuRecord::findOrFail('settings')->data,
            'status' => $menu->catalog(),
            'products' => MenuRecord::where('type', 'product')->orderBy('key')->get()->map(fn ($r) => $r->data),
        ]);
    }
    public function settings(Request $request)
    {
        $section = $request->validate(['section' => 'required|in:business,rate,delivery,payments,hours'])['section'];
        $rules = match ($section) {
            'business' => ['name' => 'required|string|max:100', 'address' => 'required|string|max:250',
                'whatsapp' => 'required|digits_between:8,15', 'timezone' => 'required|timezone',
                'lat' => 'required|numeric|between:-90,90', 'lng' => 'required|numeric|between:-180,180'],
            'rate' => ['exchangeRate' => 'required|numeric|gt:0', 'currency' => 'required|string|max:10',
                'rateDate' => 'required|date_format:Y-m-d'],
            'delivery' => ['deliveryFee' => 'required|numeric|min:0', 'deliveryZones' => 'nullable|string'],
            'payments' => ['payments' => 'required|string'],
            'hours' => ['hours' => 'required|array|size:7', 'hours.*.enabled' => 'required|boolean',
                'hours.*.open' => 'required|date_format:H:i', 'hours.*.close' => 'required|date_format:H:i'],
        };
        $data = $request->validate($rules);
        $record = MenuRecord::findOrFail('settings');
        $settings = $record->data;
        if ($section === 'business') {
            foreach (['name','address','whatsapp','timezone'] as $key) $settings['business'][$key] = $data[$key];
            $settings['business']['coordinates'] = [(float) $data['lat'], (float) $data['lng']];
        }
        if ($section === 'rate') {
            $settings['business']['exchangeRate'] = (float) $data['exchangeRate'];
            $settings['business']['currency'] = $data['currency'];
            $settings['business']['rateDate'] = $data['rateDate'];
        }
        if ($section === 'payments') {
            $settings['payments'] = array_values(array_unique(array_filter(array_map('trim', explode("\n", $data['payments'])))));
            if (!$settings['payments']) throw ValidationException::withMessages(['payments' => 'Añade un método de pago.']);
        }
        if ($section === 'hours') $settings['hours'] = $data['hours'];
        if ($section === 'delivery') {
            $settings['business']['deliveryFee'] = (float) $data['deliveryFee'];
            $zones = [];
            foreach (array_filter(array_map('trim', explode("\n", $data['deliveryZones'] ?? ''))) as $line) {
                $parts = array_map('trim', explode('|', $line));
                if (count($parts) !== 2 || !is_numeric($parts[0]) || !is_numeric($parts[1]) || $parts[0] <= 0 || $parts[1] < 0)
                    throw ValidationException::withMessages(['deliveryZones' => 'Usa radio en km | tarifa USD por línea.']);
                $zones[] = ['radius' => (float) $parts[0], 'fee' => (float) $parts[1]];
            }
            usort($zones, fn ($a, $b) => $a['radius'] <=> $b['radius']);
            $settings['deliveryZones'] = $zones;
        }
        $record->update(['data' => $settings]);
        return back()->with('saved', 'Configuración guardada.');
    }
    public function options(Request $request)
    {
        $data = $request->validate([
            'rows' => 'nullable|array',
            'rows.*' => 'array',
            'rows.*.*.name' => 'required|string|max:100',
            'rows.*.*.original' => 'nullable|string|max:100',
            'rows.sizes.*.price' => 'required|numeric|min:0',
            'rows.sauces.*.price' => 'required|numeric|min:0',
            'rows.extras.*.price' => 'required|numeric|min:0',
        ]);
        DB::transaction(function () use ($data) {
            $record = MenuRecord::whereKey('settings')->lockForUpdate()->firstOrFail();
            $settings = $record->data;
            $maps = [];
            foreach (ProductOptions::GROUPS as $group) {
                $known = ProductOptions::allowedNames($settings, $group);
                $rows = [];
                $maps[$group] = [];
                foreach ($data['rows'][$group] ?? [] as $row) {
                    $name = trim($row['name']);
                    $original = $row['original'] ?? null;
                    if ($original && !in_array($original, $known, true))
                        throw ValidationException::withMessages(['rows' => 'Una opción cambió. Recarga el panel.']);
                    if (!$name || in_array($name, array_column($rows, 'name'), true))
                        throw ValidationException::withMessages(['rows' => 'Cada opción debe tener un nombre único.']);
                    $rows[] = ['name' => $name, 'price' => (float) ($row['price'] ?? 0)];
                    if ($original) $maps[$group][$original] = $name;
                }
                $settings[$group] = $group === 'exclusions' ? array_column($rows, 'name') : $rows;
            }
            $record->update(['data' => $settings]);
            foreach (MenuRecord::where('type', 'product')->get() as $productRecord) {
                $product = $productRecord->data;
                foreach (ProductOptions::GROUPS as $group) {
                    $assigned = $product['optionGroups'][$group] ?? [];
                    $product['optionGroups'][$group] = array_values(array_filter(array_map(
                        fn ($name) => $maps[$group][$name] ?? null, $assigned
                    ), fn ($name) => $name !== null));
                }
                $productRecord->update(['data' => $product]);
            }
        });
        return back()->with('saved', 'Opciones actualizadas.');
    }
    public function saveProduct(Request $request)
    {
        $data = $request->validate([
            'id' => 'nullable|string|max:100', 'name' => 'required|string|max:150',
            'description' => 'required|string|max:1000', 'price' => 'required|numeric|min:0',
            'category' => 'required|string|max:100', 'course' => 'required|string|max:100',
            'image' => 'nullable|string|max:500', 'icon' => 'nullable|string|max:20',
            'badge' => 'nullable|string|max:80', 'popularity' => 'required|integer|min:0',
            'available' => 'required|boolean',
            'optionGroups' => 'nullable|array',
            'optionGroups.*' => 'array',
            'optionGroups.*.*' => 'string',
        ]);
        $id = $data['id'] ?: (Str::slug($data['name']).'-'.Str::lower(Str::random(6)));
        if ($data['id']) MenuRecord::where('type', 'product')->where('key', 'product:'.$id)->firstOrFail();
        $data['id'] = $id;
        $data['price'] = (float) $data['price'];
        $data['popularity'] = (int) $data['popularity'];
        $data['available'] = (bool) $data['available'];
        $settings = MenuRecord::findOrFail('settings')->data;
        $submitted = $data['optionGroups'] ?? [];
        $data['optionGroups'] = [];
        foreach (ProductOptions::GROUPS as $group) {
            $names = $submitted[$group] ?? [];
            if (count($names) !== count(array_unique($names)) || array_diff($names, ProductOptions::allowedNames($settings, $group)))
                throw ValidationException::withMessages(['optionGroups' => 'Una opción ya no existe. Recarga el panel.']);
            $data['optionGroups'][$group] = array_values($names);
        }
        MenuRecord::updateOrCreate(['key' => 'product:'.$id], ['type' => 'product', 'data' => $data]);
        return back()->with('saved', 'Producto guardado.');
    }
    public function deleteProduct(string $id)
    {
        MenuRecord::where('type', 'product')->where('key', 'product:'.$id)->firstOrFail()->delete();
        return back()->with('saved', 'Producto eliminado.');
    }
}
