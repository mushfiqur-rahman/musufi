<x-layouts.admin title="Connections">
    <p class="mb-6 max-w-4xl text-muted">Connect a service when you have an account with it. Fill in its keys, switch it on and save. Everything here is optional, and the shop works without it. Keys are stored encrypted and are never shown again.</p>
    <div class="max-w-4xl space-y-6">
        <h2 class="text-lg font-semibold">Online payment</h2>
        <p class="text-sm text-muted">One is enough. You can also switch on several, and customers choose.</p>
        @foreach ($services as $service)
            @if ($service === App\Enums\Service::BdCourier)<h2 class="pt-4 text-lg font-semibold">Other services</h2>@endif
            @php
                $id = $service->value;
                $saved = $connections->find($service);
                $ready = $connections->isReady($service);
                $address = $service->shopAddress();
            @endphp
            <section class="panel scroll-mt-4" id="{{ $id }}" aria-labelledby="{{ $id }}-title">
                <div class="flex flex-wrap items-start gap-4">
                    <span class="grid size-12 shrink-0 place-items-center rounded-lg bg-green-50 text-xl text-green-800"><i class="{{ $service->icon() }}" aria-hidden="true"></i></span>
                    <div class="min-w-0 flex-1"><h2 id="{{ $id }}-title" class="text-lg font-semibold">{{ $service->label() }}</h2><p class="text-sm text-muted">{{ $service->about() }}</p></div>
                    <x-badge :tone="$ready ? ($saved->problem ? 'red' : 'green') : 'gray'">{{ $ready ? ($saved->problem ? 'Problem' : 'On') : ($saved ? 'Off' : 'Not connected') }}</x-badge>
                </div>
                @if ($ready && $saved->problem)
                    <p class="mt-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-danger">{{ $saved->problem }}</p>
                @elseif ($ready && $saved->worked_at)
                    <p class="mt-4 text-sm text-green-800"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> Last worked {{ $saved->worked_at->diffForHumans() }}</p>
                @endif
                <details class="mt-4" @if ($errors->has("{$id}.*") || ($saved && ! $ready)) open @endif>
                    <summary class="link cursor-pointer font-medium">{{ $saved ? 'Change' : 'Set up' }}</summary>
                    <p class="my-4 text-sm">{{ $service->help() }} <a class="link" href="{{ $service->website() }}" target="_blank" rel="noopener">Open {{ $service->label() }}</a></p>
                    <form method="post" action="{{ route('admin.connections.update', $service) }}" class="grid gap-4 sm:grid-cols-2" autocomplete="off">
                        @csrf @method('put')
                        @foreach ($service->fields() as $name => $field)
                            @if (isset($field['options']))
                                <x-select :name="$id.'['.$name.']'" :label="$field['label']" :options="$field['options']" :value="$connections->get($service, $name)" :hint="$field['hint'] ?? null" required />
                            @elseif ($field['secret'] ?? false)
                                @php $has = filled($connections->get($service, $name)); @endphp
                                <x-input :name="$id.'['.$name.']'" type="password" :label="$field['label']" :hint="$has ? 'Saved. Leave this empty to keep it.' : ($field['hint'] ?? null)" autocomplete="new-password" />
                            @else
                                <x-input :name="$id.'['.$name.']'" :label="$field['label']" :value="$connections->get($service, $name)" :hint="$field['hint'] ?? null" autocomplete="off" />
                            @endif
                        @endforeach
                        @if ($address)
                            <div class="space-y-1 sm:col-span-2">
                                <label for="{{ $id }}-address" class="block text-sm font-medium">{{ $address['label'] }}</label>
                                <div class="flex gap-2"><input id="{{ $id }}-address" class="control" readonly value="{{ $address['url'] }}"><button type="button" class="btn btn-outline" data-copy="{{ $id }}-address">Copy</button></div>
                            </div>
                        @endif
                        <div class="sm:col-span-2"><x-toggle :name="$id.'[active]'" label="Switched on" :checked="$saved?->is_active ?? true" /></div>
                        <div><button class="btn btn-primary">Save</button></div>
                    </form>
                    @if ($saved)
                        <form method="post" action="{{ route('admin.connections.destroy', $service) }}" class="mt-4 border-t border-line pt-4" data-confirm="Delete the saved keys of {{ $service->label() }}?">@csrf @method('delete')<button class="btn btn-danger btn-small">Delete the keys</button></form>
                    @endif
                </details>
            </section>
        @endforeach
    </div>
</x-layouts.admin>
