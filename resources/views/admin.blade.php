@extends('layout')
@section('content')
@php($tabs = ['overview'=>'Resumen','products'=>'Productos','options'=>'Opciones','business'=>'Negocio','rate'=>'Tasa del dólar','delivery'=>'Delivery','payments'=>'Pagos','hours'=>'Horarios'])
<div class="admin-shell" data-admin-tabs>
<nav class="admin-nav" aria-label="Secciones del panel">
<span class="nav-label">Gestión</span>
@foreach($tabs as $key=>$label)
<a href="#{{ $key }}" data-tab="{{ $key }}">{{ $label }}</a>
@endforeach
</nav>
<div class="admin-content">
<section data-panel="overview">
<div class="section-intro"><span class="eyelabel">Tugrill</span><h1>Resumen del restaurante</h1><p>Accesos rápidos y estado del menú.</p></div>
<div class="status-strip"><span class="badge {{ $status['open'] ? 'available' : 'unavailable' }}">{{ $status['open'] ? 'Local abierto' : 'Local cerrado' }}</span>
<span class="badge {{ $status['rateCurrent'] ? 'available' : 'unavailable' }}">{{ $status['rateCurrent'] ? 'Tasa vigente' : 'Tasa pendiente' }}</span></div>
<div class="stat-grid">
<div class="stat"><small>Productos</small><strong>{{ $products->count() }}</strong></div>
<div class="stat"><small>Disponibles</small><strong>{{ $products->filter(fn($p) => $p['available'] ?? true)->count() }}</strong></div>
<div class="stat"><small>Opciones</small><strong>{{ count($settings['sizes']) + count($settings['sauces']) + count($settings['extras']) + count($settings['exclusions']) }}</strong></div>
<div class="stat"><small>Tarifa general</small><strong>&#36;{{ number_format($settings['business']['deliveryFee'], 2) }}</strong></div>
</div>
<div class="panel"><h2>Acciones rápidas</h2><div class="quick-links">
<a href="#products">Gestionar productos <span>→</span></a><a href="#options">Editar personalización <span>→</span></a><a href="#delivery">Configurar delivery <span>→</span></a><a href="#rate">Actualizar tasa <span>→</span></a>
</div></div></section>
<section data-panel="products">
<div class="section-intro"><span class="eyelabel">Menú</span><h1>Productos</h1><p>Busca, edita y asigna opciones a cada producto.</p></div>
<div class="panel"><details @if(old('_form') === 'product:new') open @endif><summary class="create-summary">+ Nuevo producto</summary>
@include('product-form', ['product'=>[]])
</details></div>
<div class="panel"><div class="list-header"><h2>Lista de productos</h2><input type="search" placeholder="Buscar nombre, categoría o tiempo…" aria-label="Buscar productos" data-product-search></div>
<p class="muted" data-search-count></p>
@foreach($products as $product)
<article class="product-entry" data-product-text="{{ $product['name'].' '.$product['category'].' '.$product['course'] }}">
<details @if(old('_form') === 'product:'.$product['id']) open @endif><summary><span><strong>{{ $product['name'] }}</strong><small>{{ $product['category'] }} · {{ $product['course'] }}</small></span>
<span class="summary-end"><b>&#36;{{ number_format($product['price'], 2) }}</b><em class="badge {{ ($product['available'] ?? true) ? 'available' : 'unavailable' }}">{{ ($product['available'] ?? true) ? 'Disponible' : 'Agotado' }}</em></span></summary>
@include('product-form', ['product'=>$product])
<form method="POST" action="/admin/products/{{ $product['id'] }}/delete" onsubmit="return confirm('¿Eliminar este producto?')">@csrf<button class="danger">Eliminar producto</button></form>
</details></article>
@endforeach
<p data-no-products hidden>No hay productos que coincidan.</p>
</div></section>
<section data-panel="options">
<div class="section-intro"><span class="eyelabel">Personalización</span><h1>Opciones del menú</h1><p>Crea opciones y asígnalas desde cada producto.</p></div>
<form class="panel" method="POST" action="/admin/options">@csrf
@foreach(['sizes'=>'Tamaños','sauces'=>'Salsas','extras'=>'Extras','exclusions'=>'Exclusiones'] as $group=>$label)
<fieldset data-option-group="{{ $group }}"><legend>{{ $label }}</legend><div class="option-rows">
@php($optionRows = old('_options_form') ? array_values(old('rows.'.$group, [])) : array_map(fn($option) => ['name' => is_array($option) ? $option['name'] : $option, 'original' => is_array($option) ? $option['name'] : $option, 'price' => is_array($option) ? $option['price'] : 0], $settings[$group]))
@foreach($optionRows as $index=>$option)
<div class="row option-row"><input type="hidden" name="rows[{{ $group }}][{{ $index }}][original]" value="{{ $option['original'] ?? '' }}">
<label>Nombre<input name="rows[{{ $group }}][{{ $index }}][name]" value="{{ $option['name'] ?? '' }}" required></label>
@if($group !== 'exclusions')<label>Precio USD<input type="number" step="0.01" min="0" name="rows[{{ $group }}][{{ $index }}][price]" value="{{ $option['price'] ?? '' }}" required></label>@endif
<button type="button" class="danger remove-option">Quitar</button></div>
@endforeach</div>
<template><div class="row option-row"><label>Nombre<input name="rows[{{ $group }}][__INDEX__][name]" required></label>
@if($group !== 'exclusions')<label>Precio USD<input type="number" step="0.01" min="0" name="rows[{{ $group }}][__INDEX__][price]" required></label>@endif
<button type="button" class="danger remove-option">Quitar</button></div></template>
<button type="button" class="secondary add-option">+ Añadir opción</button></fieldset>
@endforeach
<input type="hidden" name="_options_form" value="1">
<p class="muted">Renombrar conserva las asignaciones. Quitar una opción la elimina de los productos.</p>
<button>Guardar opciones</button></form></section>
<section data-panel="business">
<div class="section-intro"><span class="eyelabel">Configuración</span><h1>Negocio</h1><p>Datos del local y contacto del ticket.</p></div>
<form class="panel" method="POST" action="/admin/settings">@csrf<input type="hidden" name="section" value="business">
<div class="grid">
@foreach(['name'=>'Nombre','address'=>'Dirección','whatsapp'=>'WhatsApp con código de país','timezone'=>'Zona horaria'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old('section') === 'business' ? old($key) : $settings['business'][$key] }}" required></label>
@endforeach
@foreach(['lat'=>'Latitud','lng'=>'Longitud'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ old('section') === 'business' ? old($key) : $settings['business']['coordinates'][$key === 'lat' ? 0 : 1] }}" required></label>
@endforeach
</div><button>Guardar negocio</button></form></section>
<section data-panel="rate">
<div class="section-intro"><span class="eyelabel">Moneda</span><h1>Tasa del dólar</h1><p>Define la tasa usada para convertir los pedidos.</p></div>
<form class="panel" method="POST" action="/admin/settings">@csrf<input type="hidden" name="section" value="rate">
<div class="grid"><label>Moneda local<input name="currency" value="{{ old('currency', $settings['business']['currency']) }}" required></label>
<label>Moneda local por USD<input type="number" step="any" min="0.000001" name="exchangeRate" value="{{ old('exchangeRate', $settings['business']['exchangeRate']) }}" required></label>
<label>Fecha de la tasa<input type="date" name="rateDate" value="{{ old('rateDate', $settings['business']['rateDate'] ?? '') }}" required></label></div>
<button>Guardar tasa</button></form></section>
<section data-panel="delivery">
<div class="section-intro"><span class="eyelabel">Envíos</span><h1>Delivery</h1><p>Configura el costo general y las zonas de entrega.</p></div>
<form class="panel" method="POST" action="/admin/settings">@csrf<input type="hidden" name="section" value="delivery">
<label>Tarifa general USD<input type="number" min="0" step="0.01" name="deliveryFee" value="{{ old('deliveryFee', $settings['business']['deliveryFee']) }}" required></label>
<label>Zonas de envío<textarea name="deliveryZones" data-lines-editor="zones" placeholder="3 | 1.50">{{ old('deliveryZones', implode("\n", array_map(fn($z) => $z['radius'].' | '.$z['fee'], $settings['deliveryZones'] ?? []))) }}</textarea></label>
<p class="muted">Una línea por radio en km y tarifa USD. Sin zonas se aplica la tarifa general.</p><button>Guardar delivery</button></form></section>
<section data-panel="payments">
<div class="section-intro"><span class="eyelabel">Cobros</span><h1>Métodos de pago</h1><p>Opciones disponibles para el cliente.</p></div>
<form class="panel" method="POST" action="/admin/settings">@csrf<input type="hidden" name="section" value="payments">
<label>Métodos disponibles<textarea name="payments" data-lines-editor="payments" required>{{ old('payments', implode("\n", $settings['payments'])) }}</textarea></label><button>Guardar pagos</button></form></section>
<section data-panel="hours">
<div class="section-intro"><span class="eyelabel">Disponibilidad</span><h1>Horarios</h1><p>Activa los días y define apertura y cierre.</p></div>
<form class="panel" method="POST" action="/admin/settings">@csrf<input type="hidden" name="section" value="hours">
@foreach([1=>'Lunes',2=>'Martes',3=>'Miércoles',4=>'Jueves',5=>'Viernes',6=>'Sábado',7=>'Domingo'] as $day=>$label)
<div class="row hour-row"><label class="check"><input type="hidden" name="hours[{{ $day }}][enabled]" value="0"><input type="checkbox" name="hours[{{ $day }}][enabled]" value="1" @checked(old('section') === 'hours' ? old('hours.'.$day.'.enabled') : $settings['hours'][$day]['enabled'])>{{ $label }}</label>
<label>Abre<input type="time" name="hours[{{ $day }}][open]" value="{{ old('section') === 'hours' ? old('hours.'.$day.'.open') : $settings['hours'][$day]['open'] }}" required></label>
<label>Cierra<input type="time" name="hours[{{ $day }}][close]" value="{{ old('section') === 'hours' ? old('hours.'.$day.'.close') : $settings['hours'][$day]['close'] }}" required></label></div>
@endforeach
<button>Guardar horarios</button></form></section>
</div></div>
@endsection
