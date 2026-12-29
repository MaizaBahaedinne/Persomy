<x-layouts.app :title="$project->exists ? __('crm.projects.edit') . ' · ' . $project->code : __('crm.projects.new')">
    <form method="post" action="{{ $project->exists ? route('projects.update', $project) : route('projects.store') }}" class="stack">
        @csrf @if ($project->exists) @method('put') @endif
        <fieldset class="panel">
            <legend>{{ __('crm.projects.general') }}</legend>
            <div class="grid-2">
                <div class="field span-2"><label for="name">{{ __('crm.projects.name') }}</label><input id="name" name="name" value="{{ old('name', $project->name) }}" maxlength="200" required></div>
                <div class="field"><label for="company_id">{{ __('crm.quotes.client') }}</label>
                    <select id="company_id" name="company_id" required><option value="">—</option>
                        @foreach ($companies as $c)<option value="{{ $c->id }}" @selected((int) old('company_id', $project->company_id) === $c->id)>{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="manager_id">{{ __('crm.projects.manager') }}</label>
                    <select id="manager_id" name="manager_id"><option value="">—</option>
                        @foreach ($staff as $id => $name)<option value="{{ $id }}" @selected((int) old('manager_id', $project->manager_id) === $id)>{{ $name }}</option>@endforeach
                    </select></div>
                <div class="field"><label for="status">{{ __('crm.quotes.status') }}</label>
                    <select id="status" name="status">@foreach (\App\Models\Project::STATUSES as $s)<option value="{{ $s }}" @selected(old('status', $project->status) === $s)>{{ __('crm.projects.statuses.' . $s) }}</option>@endforeach</select></div>
                <div class="field"><label for="start_date">{{ __('crm.projects.start_date') }}</label><input id="start_date" name="start_date" type="date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}"></div>
                <div class="field"><label for="due_date">{{ __('crm.projects.due_date') }}</label><input id="due_date" name="due_date" type="date" value="{{ old('due_date', $project->due_date?->format('Y-m-d')) }}"></div>
                <div class="field span-2"><label for="description">{{ __('crm.projects.description') }}</label><textarea id="description" name="description" rows="4" maxlength="5000">{{ old('description', $project->description) }}</textarea></div>
            </div>
        </fieldset>
        <fieldset class="panel">
            <legend>{{ __('crm.projects.budget') }}</legend>
            <div class="grid-2">
                <div class="field"><label for="budget_amount">{{ __('crm.projects.budget_amount') }}</label><input id="budget_amount" name="budget_amount" value="{{ old('budget_amount', $project->budget_amount !== null ? rtrim(rtrim((string) $project->budget_amount, '0'), '.') : '') }}" inputmode="decimal" dir="ltr"></div>
                <div class="field"><label for="currency">{{ __('crm.companies.currency') }}</label>
                    <select id="currency" name="currency">@foreach ($currencies as $code)<option value="{{ $code }}" @selected(old('currency', $project->currency) === $code)>{{ $code }}</option>@endforeach</select></div>
                <div class="field"><label for="budget_hours">{{ __('crm.projects.budget_hours') }}</label><input id="budget_hours" name="budget_hours" value="{{ old('budget_hours', $project->budget_hours !== null ? rtrim(rtrim((string) $project->budget_hours, '0'), '.') : '') }}" inputmode="decimal" dir="ltr"></div>
            </div>
            <div class="check"><input type="hidden" name="client_visible" value="0"><input id="client_visible" type="checkbox" name="client_visible" value="1" @checked(old('client_visible', $project->client_visible))><label for="client_visible">{{ __('crm.projects.client_visible') }}</label></div>
            <p class="help">{{ __('crm.projects.client_visible_help') }}</p>
        </fieldset>
        <p class="actions"><button class="btn primary" type="submit">{{ __('crm.save') }}</button> <a class="btn" href="{{ $project->exists ? route('projects.show', $project) : route('projects.index') }}">{{ __('crm.cancel') }}</a></p>
    </form>
    @if ($project->exists)
        <form method="post" action="{{ route('projects.destroy', $project) }}" data-confirm="{{ __('crm.projects.confirm_delete') }}" class="danger-zone">@csrf @method('delete')
            <button class="btn danger" type="submit">{{ __('crm.delete') }}</button> <span class="help">{{ __('crm.projects.delete_help') }}</span>
        </form>
    @endif
</x-layouts.app>
