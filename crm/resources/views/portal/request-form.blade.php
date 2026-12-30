<x-layouts.portal :title="__('crm.portal.new_request')">
    <p><a href="{{ route('portal.requests') }}">{{ app()->getLocale() === 'ar' ? '→' : '←' }} {{ __('crm.portal.requests') }}</a></p>
    <h1>{{ __('crm.portal.new_request') }}</h1>
    <form method="post" action="{{ route('portal.requests.store') }}" class="panel stack">
        @csrf
        <div class="grid-2">
            <div class="field"><label for="category">{{ __('crm.requests.category') }}</label>
                <select id="category" name="category" required>
                    @foreach (\App\Models\ClientRequest::CATEGORIES as $c)<option value="{{ $c }}" @selected(old('category', $category) === $c)>{{ __('crm.requests.categories.' . $c) }}</option>@endforeach
                </select></div>
            <div class="field"><label for="project_id">{{ __('crm.requests.project') }}</label>
                <select id="project_id" name="project_id"><option value="">{{ __('crm.portal.no_project') }}</option>
                    @foreach ($projects as $p)<option value="{{ $p->id }}" @selected((int) old('project_id', $projectId) === $p->id)>{{ $p->name }}</option>@endforeach
                </select></div>
            <div class="field span-2"><label for="subject">{{ __('crm.requests.subject') }}</label><input id="subject" name="subject" maxlength="150" required value="{{ old('subject') }}"></div>
            <div class="field span-2"><label for="body">{{ __('crm.portal.message') }}</label><textarea id="body" name="body" rows="7" maxlength="5000" required>{{ old('body') }}</textarea>
                <p class="help">{{ __('crm.portal.message_help') }}</p></div>
        </div>
        <p><button class="btn primary" type="submit">{{ __('crm.requests.send') }}</button></p>
    </form>
</x-layouts.portal>
