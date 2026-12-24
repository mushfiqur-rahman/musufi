<x-layouts.admin title="Settings">
    <form method="post" action="{{ route('admin.settings.update') }}" class="max-w-4xl space-y-6">
        @csrf @method('put')
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Contact</h2>
            <x-input name="contact[phone]" label="Phone" hint="Shown to customers in the shop" :value="$settings->get('contact.phone')" required />
            <x-input name="contact[whatsapp]" label="WhatsApp number" hint="With country code, no plus: 8801XXXXXXXXX" :value="$settings->get('contact.whatsapp')" />
            <x-input name="contact[email]" type="email" label="Email for new order alerts" :value="$settings->get('contact.email')" />
            <x-input name="contact[facebook]" type="url" label="Facebook page" :value="$settings->get('contact.facebook')" />
            <x-input name="contact[address]" label="Address" :value="$settings->get('contact.address')" required />
            <x-select name="contact[district_id]" label="District of the shop" hint="Delivery charges are counted from here" :options="$districts" :value="$settings->get('contact.district_id')" required />
            <x-input name="contact[map]" type="url" label="Link to the shop on Google Maps" :value="$settings->get('contact.map')" />
            <x-input name="contact[hours]" label="Opening hours" :value="$settings->get('contact.hours')" />
            <x-input name="contact[dbid]" label="Digital Business ID (DBID)" :value="$settings->get('contact.dbid')" />
            <x-input name="contact[trade_licence]" label="Trade licence number" hint="Shown at the bottom of the shop" :value="$settings->get('contact.trade_licence')" />
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Delivery</h2>
            @foreach (App\Enums\DeliveryZone::cases() as $zone)
                <x-input :name="'delivery['.$zone->value.'_fee]'" type="number" min="0" :label="$zone->label().' (taka)'" :value="$settings->get('delivery.'.$zone->value.'_fee')" required />
                <x-input :name="'delivery['.$zone->value.'_days]'" :label="$zone->label().', time'" :value="$settings->get('delivery.'.$zone->value.'_days')" required />
            @endforeach
            <x-input name="delivery[free_over]" type="number" min="1" label="Free delivery from (taka)" hint="Empty means never free" :value="$settings->get('delivery.free_over')" />
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Payment</h2>
            <div class="sm:col-span-2"><x-toggle name="payment[cod]" label="Cash on delivery" :checked="$settings->get('payment.cod')" /><p class="text-sm text-muted">Rocket, bank transfer, SSLCommerz and more are in <a class="link" href="{{ route('admin.payment-accounts.index') }}">Payment methods</a>.</p></div>
            <x-input name="payment[bkash_number]" label="bKash number" hint="Empty hides bKash. Customers send money and type the transaction ID, and you check it." :value="$settings->get('payment.bkash_number')" />
            <x-input name="payment[nagad_number]" label="Nagad number" hint="Empty hides Nagad" :value="$settings->get('payment.nagad_number')" />
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Fake order protection</h2>
            <x-input name="fraud[ip_orders]" type="number" min="1" label="Orders from one IP address in 24 hours" hint="Empty means no limit. Mobile networks share IP addresses, so raise this if real customers are stopped." :value="$settings->get('fraud.ip_orders')" />
            <x-input name="fraud[phone_orders]" type="number" min="1" label="Orders from one phone number in 24 hours" hint="Empty means no limit" :value="$settings->get('fraud.phone_orders')" />
            <p class="text-sm text-muted sm:col-span-2">A stopped customer is asked to call you. You can still make the order for them. Stopped orders are in the activity log as "Order refused".</p>
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Sign-in codes by SMS</h2>
            <x-input name="signin[codes_per_phone]" type="number" min="1" label="Codes to one phone number in 24 hours" :value="$settings->get('signin.codes_per_phone')" required />
            <x-input name="signin[codes_per_day]" type="number" min="1" label="Codes from the whole shop in 24 hours" hint="Every SMS costs money, so this caps the bill" :value="$settings->get('signin.codes_per_day')" required />
            @unless (app(App\Services\Sms::class)->isReady() && config('services.sms.driver') !== 'log')<p class="text-sm text-danger sm:col-span-2">SMS is not connected yet, so no codes are going out. Connect it in <a class="underline" href="{{ route('admin.connections.index') }}#sms">Connections</a>.</p>@endunless
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Uploaded pictures</h2>
            <div class="sm:col-span-2">
                <x-toggle name="pictures[webp]" label="Compress pictures and save them as WebP" :checked="$settings->get('pictures.webp')" />
                <p class="text-sm text-muted">For new photos of products, banners, posts and the logo. Switched off, the file is kept as it is. A phone photo can then show where it was taken, and pages load slower.</p>
                @unless (App\Services\ImageStore::canCompress())<p class="mt-1 text-sm text-danger">This server cannot make WebP pictures. Switch on PHP's GD extension first.</p>@endunless
            </div>
            <x-select name="pictures[quality]" label="Quality" :options="App\Services\ImageStore::QUALITIES" :value="$settings->get('pictures.quality')" required />
            <x-select name="pictures[longest_side]" label="Longest side" hint="Bigger pictures are made smaller" :options="App\Services\ImageStore::SIDES" :value="$settings->get('pictures.longest_side')" required />
        </section>
        <section class="panel grid gap-4 sm:grid-cols-2"><h2 class="font-semibold sm:col-span-2">Google and Bing</h2>
            <x-input name="seo[google]" label="Google Search Console code" hint="Choose the HTML tag method there and paste the tag here" :value="$settings->get('seo.google')" />
            <x-input name="seo[bing]" label="Bing Webmaster Tools code" hint="Paste the meta tag here" :value="$settings->get('seo.bing')" />
        </section>
        <section class="panel space-y-4"><h2 class="font-semibold">Line at the top of the shop</h2><x-toggle name="announcement[active]" label="Show it" :checked="$settings->get('announcement.active')" /><x-input name="announcement[text]" label="Text" :value="$settings->get('announcement.text')" maxlength="200" /></section>
        <button class="btn btn-primary">Save settings</button>
    </form>
    <section class="panel mt-6 max-w-4xl">
        <h2 class="font-semibold">Email</h2>
        <p class="my-3 text-sm text-muted">Customers get emails from {{ config('mail.from.address') }}. @if (in_array(config('mail.default'), ['log', 'array'], true)) <b class="text-danger">Not connected yet, so no emails are going out.</b> @endif</p>
        <form method="post" action="{{ route('admin.settings.test-email') }}">@csrf<button class="btn btn-outline">Send a test email to me</button></form>
    </section>
</x-layouts.admin>
