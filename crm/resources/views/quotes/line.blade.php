{{-- Une ligne de l'éditeur. $i : index (ou __i__ dans le modèle) ; $line : tableau de valeurs. --}}
<tr class="qline" data-line>
    <td class="qline-kind">
        <label class="sr-only" for="lines-{{ $i }}-kind">{{ __('crm.quotes.line_kind') }}</label>
        <select id="lines-{{ $i }}-kind" name="lines[{{ $i }}][kind]" data-field="kind">
            <option value="item" @selected(($line['kind'] ?? 'item') === 'item')>{{ __('crm.quotes.kinds.item') }}</option>
            <option value="section" @selected(($line['kind'] ?? 'item') === 'section')>{{ __('crm.quotes.kinds.section') }}</option>
        </select>
    </td>
    <td class="qline-desc">
        <label class="sr-only" for="lines-{{ $i }}-product">{{ __('crm.quotes.from_catalog') }}</label>
        <select id="lines-{{ $i }}-product" name="lines[{{ $i }}][product_id]" data-field="product" class="item-only">
            <option value="">{{ __('crm.quotes.free_line') }}</option>
            @foreach ($products as $p)<option value="{{ $p->id }}" @selected((int) ($line['product_id'] ?? 0) === $p->id)>{{ $p->name($quote->locale) }}</option>@endforeach
        </select>
        <label class="sr-only" for="lines-{{ $i }}-description">{{ __('documents.description') }}</label>
        <textarea id="lines-{{ $i }}-description" name="lines[{{ $i }}][description]" rows="2" maxlength="5000" data-field="description">{{ $line['description'] ?? '' }}</textarea>
    </td>
    <td class="item-only">
        <label class="sr-only" for="lines-{{ $i }}-quantity">{{ __('documents.quantity') }}</label>
        <input id="lines-{{ $i }}-quantity" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '1' }}" inputmode="decimal" dir="ltr" data-field="quantity" size="5">
        <label class="sr-only" for="lines-{{ $i }}-unit">{{ __('crm.products.unit') }}</label>
        <select id="lines-{{ $i }}-unit" name="lines[{{ $i }}][unit]" data-field="unit">@foreach ($units as $u)<option value="{{ $u }}" @selected(($line['unit'] ?? 'unit') === $u)>{{ __('documents.units.' . $u) }}</option>@endforeach</select>
    </td>
    <td class="item-only">
        <label class="sr-only" for="lines-{{ $i }}-price">{{ __('documents.unit_price') }}</label>
        <input id="lines-{{ $i }}-price" name="lines[{{ $i }}][unit_price]" value="{{ $line['unit_price'] ?? '' }}" inputmode="decimal" dir="ltr" data-field="price" size="8">
    </td>
    <td class="item-only">
        <label class="sr-only" for="lines-{{ $i }}-discount">{{ __('documents.discount') }} %</label>
        <input id="lines-{{ $i }}-discount" name="lines[{{ $i }}][discount_percent]" value="{{ $line['discount_percent'] ?? '0' }}" inputmode="decimal" dir="ltr" data-field="discount" size="3">
    </td>
    <td class="item-only">
        <label class="sr-only" for="lines-{{ $i }}-tax">{{ __('documents.vat') }}</label>
        <select id="lines-{{ $i }}-tax" name="lines[{{ $i }}][tax_rate_id]" data-field="tax"><option value="">0 %</option>@foreach ($taxRates as $r)<option value="{{ $r->id }}" data-rate="{{ $r->rate }}" @selected((int) ($line['tax_rate_id'] ?? 0) === $r->id)>{{ $r->name }}</option>@endforeach</select>
    </td>
    <td class="num item-only" data-field="total" dir="ltr"></td>
    <td><button type="button" class="link danger-link" data-remove-line hidden>{{ __('crm.delete') }}</button></td>
</tr>
