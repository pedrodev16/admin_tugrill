<?php
namespace App\Http\Controllers;
use App\Services\MenuService;
use App\Services\QuoteService;
use Illuminate\Http\Request;
class CatalogController extends Controller
{
    public function show(MenuService $menu) { return response()->json($menu->catalog()); }
    public function quote(Request $request, QuoteService $quotes)
    {
        $data = $request->validate([
            'items' => 'required|array|list|min:1|max:100',
            'items.*.id' => 'required|string',
            'items.*.quantity' => 'required|integer|min:1|max:99',
            'items.*.size' => 'present|nullable|string',
            'items.*.sauces' => 'present|array',
            'items.*.sauces.*' => 'string',
            'items.*.extras' => 'present|array',
            'items.*.extras.*' => 'string',
            'items.*.exclusions' => 'present|array',
            'items.*.exclusions.*' => 'string',
            'mode' => 'required|in:Delivery,Retiro en local',
            'payment' => 'required|string',
            'location' => 'nullable|array|list|size:2',
            'location.*' => 'numeric',
        ]);
        return response()->json($quotes->quote($data));
    }
}
