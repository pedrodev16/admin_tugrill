@php($formKey = 'product:'.($product['id'] ?? 'new'))
@php($restore = old('_form') === $formKey)
<form method="POST" action="/admin/products">@csrf
<input type="hidden" name="_form" value="{{ $formKey }}">
<input type="hidden" name="id" value="{{ $product['id'] ?? '' }}">
<div class="grid">
@foreach(['name'=>'Nombre','price'=>'Precio USD','category'=>'Categoría','course'=>'Tiempo del menú','image'=>'URL o ruta de imagen','icon'=>'Icono','badge'=>'Etiqueta','popularity'=>'Popularidad'] as $key=>$label)
<label>{{ $label }}<input name="{{ $key }}" value="{{ $restore ? old($key) : ($product[$key] ?? ($key === 'popularity' ? 0 : '')) }}" @if(in_array($key,['name','price','category','course','popularity'])) required @endif></label>
@endforeach
</div>
<label>Descripción<textarea name="description" required>{{ $restore ? old('description') : ($product['description'] ?? '') }}</textarea></label>
<h3>Opciones permitidas</h3><p>Marca únicamente las opciones que correspondan a este producto.</p>
<div class="grid">
@foreach(['sizes'=>'Tamaños','sauces'=>'Salsas','extras'=>'Extras','exclusions'=>'Exclusiones'] as $group=>$label)
<fieldset><legend>{{ $label }}</legend>
@forelse($settings[$group] as $option)
@php($name = is_array($option) ? $option['name'] : $option)
<label class="check"><input type="checkbox" name="optionGroups[{{ $group }}][]" value="{{ $name }}" @checked(in_array($name, $restore ? (old('optionGroups.'.$group) ?? []) : ($product['optionGroups'][$group] ?? []), true))>
{{ $name }} @if(is_array($option))<small>+&#36;{{ $option['price'] }}</small>@endif</label>
@empty
<small>Sin opciones creadas.</small>
@endforelse
</fieldset>
@endforeach
</div>
<label class="check"><input type="hidden" name="available" value="0"><input type="checkbox" name="available" value="1" @checked($restore ? (bool) old('available') : ($product['available'] ?? true))>Disponible</label>
<button>Guardar producto</button>
</form>
