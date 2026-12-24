<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Service;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Services\Connections;
use App\Services\PaymentOptions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/** Keys of outside services. A saved secret is never sent back to the browser. */
class ConnectionController extends Controller
{
    public function __construct(private readonly Connections $connections, private readonly PaymentOptions $options) {}

    public function index(): View
    {
        return view('admin.connections', ['services' => Service::cases(), 'connections' => $this->connections]);
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        // Every field is named after its service, like "sms[key]", because all forms are on one page.
        $fields = collect($service->fields())->keyBy(fn (array $f, string $name) => "{$service->value}.{$name}");
        $data = $request->validate([
            $service->value => ['required', 'array:active,'.implode(',', array_keys($service->fields()))],
            "{$service->value}.active" => ['required', 'boolean'],
            ...$fields->map(fn (array $f) => isset($f['options'])
                ? ['required', Rule::in(array_keys($f['options']))]
                : ['nullable', ...$f['rules']])->all(),
        ], [], $fields->map(fn (array $f) => $f['label'])->all())[$service->value];
        $active = (bool) Arr::pull($data, 'active');
        if (! $active) {
            $this->keepAWayToPay($service);
        }

        $this->connections->save($service, $active, $data);
        ActivityLog::record('connection.save', $service->label(), ['on' => $active]);

        if ($active && $missing = $this->connections->missing($service)) {
            return $this->to($service)->with('error', $service->label().' is saved, but it stays off until you fill in: '.implode(', ', $missing).'.');
        }

        return $this->to($service)->with('success', $service->label().($active ? ' is on.' : ' is saved and switched off.'));
    }

    public function destroy(Service $service): RedirectResponse
    {
        $this->keepAWayToPay($service);
        $this->connections->forget($service);
        ActivityLog::record('connection.delete', $service->label());

        return $this->to($service)->with('success', 'The keys of '.$service->label().' are deleted.');
    }

    private function keepAWayToPay(Service $service): void
    {
        if ($service->gateway() !== null && $this->options->withoutCompany() === []) {
            throw ValidationException::withMessages(["{$service->value}.active" => 'Switch on cash on delivery, bKash or Nagad in Settings first. Otherwise nobody can order.']);
        }
    }

    private function to(Service $service): RedirectResponse
    {
        return redirect()->route('admin.connections.index')->withFragment($service->value);
    }
}
