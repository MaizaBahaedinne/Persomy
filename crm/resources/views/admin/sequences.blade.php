<x-layouts.app :title="__('crm.nav.sequences')">
    <form method="post" action="{{ route('admin.sequences.update') }}" class="panel stack">
        @csrf @method('put')
        <p class="muted">{{ __('crm.sequences.help', ['year' => $year]) }}</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th scope="col">{{ __('crm.sequences.type') }}</th><th scope="col">{{ __('crm.sequences.prefix') }}</th><th scope="col">{{ __('crm.sequences.padding') }}</th><th scope="col">{{ __('crm.sequences.next') }}</th><th scope="col">{{ __('crm.sequences.preview') }}</th></tr></thead>
                <tbody>
                @foreach ($sequences as $type => $seq)
                    <tr>
                        <th scope="row">{{ __('crm.sequences.types.' . $type) }}</th>
                        <td><input aria-label="{{ __('crm.sequences.prefix') }}" name="seq[{{ $type }}][prefix]" value="{{ old("seq.$type.prefix", $seq->prefix) }}" dir="ltr" maxlength="20" required></td>
                        <td><input aria-label="{{ __('crm.sequences.padding') }}" name="seq[{{ $type }}][padding]" type="number" min="3" max="8" value="{{ old("seq.$type.padding", $seq->padding) }}" required></td>
                        <td><input aria-label="{{ __('crm.sequences.next') }}" name="seq[{{ $type }}][next_number]" type="number" min="1" value="{{ old("seq.$type.next_number", $seq->next_number) }}" required></td>
                        <td dir="ltr"><code>{{ $seq->format($seq->next_number) }}</code></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        <p><button class="btn primary" type="submit">{{ __('crm.save') }}</button></p>
    </form>
</x-layouts.app>
