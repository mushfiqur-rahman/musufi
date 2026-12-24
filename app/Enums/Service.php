<?php

namespace App\Enums;

use App\Services\Payments\AamarPay;
use App\Services\Payments\BkashOnline;
use App\Services\Payments\Gateway;
use App\Services\Payments\PayStation;
use App\Services\Payments\ShurjoPay;
use App\Services\Payments\SslCommerz;

/**
 * Outside companies the owner can connect in Admin > Connections. A new one
 * needs a case here and a class in app/Services that uses its keys.
 */
enum Service: string
{
    case SslCommerz = 'sslcommerz';
    case PayStation = 'paystation';
    case AamarPay = 'aamarpay';
    case ShurjoPay = 'shurjopay';
    case BkashOnline = 'bkash_online';
    case BdCourier = 'bdcourier';
    case Facebook = 'facebook';
    case Sms = 'sms';
    case Google = 'google';

    /** @return class-string<Gateway>|null The class that talks to this company, when it takes payments. */
    public function gateway(): ?string
    {
        return match ($this) {
            self::SslCommerz => SslCommerz::class,
            self::PayStation => PayStation::class,
            self::AamarPay => AamarPay::class,
            self::ShurjoPay => ShurjoPay::class,
            self::BkashOnline => BkashOnline::class,
            default => null,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::SslCommerz => 'SSLCommerz',
            self::PayStation => 'PayStation',
            self::AamarPay => 'aamarPay',
            self::ShurjoPay => 'shurjoPay',
            self::BkashOnline => 'bKash online payment',
            self::BdCourier => 'BD Courier',
            self::Facebook => 'Facebook ads',
            self::Sms => 'SMS (sms.net.bd)',
            self::Google => 'Google sign-in',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::SslCommerz, self::PayStation, self::AamarPay, self::ShurjoPay => 'fa-solid fa-credit-card',
            self::BkashOnline => 'fa-solid fa-mobile-screen',
            self::BdCourier => 'fa-solid fa-truck-fast',
            self::Facebook => 'fa-brands fa-facebook',
            self::Sms => 'fa-solid fa-comment-sms',
            self::Google => 'fa-brands fa-google',
        };
    }

    public function about(): string
    {
        return match ($this) {
            self::SslCommerz, self::PayStation, self::AamarPay, self::ShurjoPay => 'Customers pay online with bKash, Nagad, other mobile wallets or a card. The order is marked as paid by itself.',
            self::BkashOnline => 'Customers pay on the page of bKash itself, without another company in between. The order is marked as paid by itself.',
            self::BdCourier => 'See on every order how many parcels this phone number received or sent back before.',
            self::Facebook => 'Tells Facebook which visits and orders came from your ads, from the browser and from the server. Visitors are asked first.',
            self::Sms => 'Customers sign in with a code sent to their mobile.',
            self::Google => 'Customers sign in with their Google account.',
        };
    }

    /** Where the owner gets the keys. */
    public function help(): string
    {
        return match ($this) {
            self::SslCommerz => 'Open a merchant account with SSLCommerz. They send the store ID and store password by email. It is not the password of their merchant panel.',
            self::AamarPay => 'Open a merchant account with aamarPay. They give you the store ID and signature key.',
            self::ShurjoPay => 'Open a merchant account with shurjoPay. They give you the username, password and order prefix.',
            self::BkashOnline => 'Ask bKash for a merchant account with "Tokenized Checkout" version 2. They give you four keys.',
            self::PayStation => 'Open a merchant account with PayStation. They give you the merchant ID and password.',
            self::BdCourier => 'Open an account with BD Courier and copy the API key from Settings there. The free plan has a daily limit.',
            self::Facebook => 'In Meta Events Manager, open your pixel (dataset). Under Settings > Conversions API, choose "Generate access token".',
            self::Sms => 'Open an account with sms.net.bd and copy the API key. Every SMS costs money.',
            self::Google => 'In Google Cloud, under APIs & Services > Credentials, make an OAuth client of the type "Web application".',
        };
    }

    public function website(): string
    {
        return match ($this) {
            self::SslCommerz => 'https://sslcommerz.com',
            self::PayStation => 'https://paystation.com.bd',
            self::AamarPay => 'https://aamarpay.com',
            self::ShurjoPay => 'https://shurjopay.com.bd',
            self::BkashOnline => 'https://developer.bka.sh',
            self::BdCourier => 'https://bdcourier.com',
            self::Facebook => 'https://business.facebook.com/events_manager2',
            self::Sms => 'https://sms.net.bd',
            self::Google => 'https://console.cloud.google.com/apis/credentials',
        };
    }

    /** @return array{label: string, url: string}|null An address of this shop that the company asks for. */
    public function shopAddress(): ?array
    {
        return match ($this) {
            self::PayStation, self::AamarPay, self::ShurjoPay => ['label' => 'IPN URL: send this to '.$this->label().', so a payment is seen even when the customer closes the page', 'url' => route('pay.notify')],
            self::Google => ['label' => 'Authorised redirect URI: paste this at Google', 'url' => route('login.google.callback')],
            default => null,
        };
    }

    /**
     * What the owner fills in. A "secret" is never shown again after saving.
     *
     * @return array<string, array{label: string, rules: list<string>, secret?: bool, required?: bool, hint?: string, options?: array<string, string>}>
     */
    public function fields(): array
    {
        $key = ['string', 'max:500', 'regex:/^[\x21-\x7E]+$/'];
        $payment = [
            'mode' => ['label' => 'Mode', 'rules' => [], 'options' => ['test' => 'Test: only staff see it, no real money', 'live' => 'Live: customers pay real money'], 'hint' => 'Test and live have different keys.'],
            'title' => ['label' => 'Name at checkout', 'rules' => ['string', 'max:60'], 'hint' => 'Empty shows "'.($this === self::BkashOnline ? 'Pay with bKash' : 'Pay online (bKash, Nagad or card)').'"'],
        ];

        return match ($this) {
            self::PayStation => [
                'merchant_id' => ['label' => 'Merchant ID', 'rules' => ['string', 'max:60', 'regex:/^[\w-]+$/'], 'required' => true],
                'password' => ['label' => 'Password', 'rules' => $key, 'secret' => true, 'required' => true],
                'charge' => ['label' => 'Who pays the PayStation charge?', 'rules' => [], 'options' => ['shop' => 'The shop', 'customer' => 'The customer, on top of the order']],
                ...$payment,
            ],
            self::SslCommerz => [
                'store_id' => ['label' => 'Store ID', 'rules' => $key, 'required' => true],
                'password' => ['label' => 'Store password', 'rules' => $key, 'secret' => true, 'required' => true],
                ...$payment,
            ],
            self::AamarPay => [
                'store_id' => ['label' => 'Store ID', 'rules' => $key, 'required' => true],
                'signature_key' => ['label' => 'Signature key', 'rules' => $key, 'secret' => true, 'required' => true],
                ...$payment,
            ],
            self::ShurjoPay => [
                'username' => ['label' => 'Username', 'rules' => $key, 'required' => true],
                'password' => ['label' => 'Password', 'rules' => $key, 'secret' => true, 'required' => true],
                'prefix' => ['label' => 'Order prefix', 'rules' => ['alpha_num:ascii', 'max:10'], 'required' => true],
                ...$payment,
            ],
            self::BkashOnline => [
                'username' => ['label' => 'Username', 'rules' => $key, 'required' => true],
                'password' => ['label' => 'Password', 'rules' => $key, 'secret' => true, 'required' => true],
                'app_key' => ['label' => 'App key', 'rules' => $key, 'required' => true],
                'app_secret' => ['label' => 'App secret', 'rules' => $key, 'secret' => true, 'required' => true],
                ...$payment,
            ],
            self::BdCourier => [
                'key' => ['label' => 'API key', 'rules' => $key, 'secret' => true, 'required' => true],
                'when' => ['label' => 'When to check', 'rules' => [], 'options' => ['button' => 'Only when staff press the button', 'always' => 'Every new website order, by itself']],
            ],
            self::Facebook => [
                'pixel_id' => ['label' => 'Pixel ID (dataset ID)', 'rules' => ['digits_between:5,25'], 'required' => true],
                'token' => ['label' => 'Conversions API access token', 'rules' => $key, 'secret' => true, 'required' => true],
                'sale' => ['label' => 'Count a sale when the order is', 'rules' => [], 'options' => ['new' => 'Placed', 'confirmed' => 'Confirmed by phone', 'delivered' => 'Delivered'], 'hint' => '"Confirmed" keeps fake orders out of your ad results.'],
                'test_code' => ['label' => 'Test event code', 'rules' => ['alpha_num:ascii', 'max:30'], 'hint' => 'Only while testing. Empty it afterwards.'],
            ],
            self::Sms => [
                'key' => ['label' => 'API key', 'rules' => $key, 'secret' => true, 'required' => true],
            ],
            self::Google => [
                'client_id' => ['label' => 'Client ID', 'rules' => $key, 'required' => true],
                'client_secret' => ['label' => 'Client secret', 'rules' => $key, 'secret' => true, 'required' => true],
            ],
        };
    }

    /** @return list<string> Like "sms.key". */
    public static function secretFields(): array
    {
        return collect(self::cases())->flatMap(fn (self $s) => collect($s->fields())->filter(fn (array $f) => $f['secret'] ?? false)
            ->keys()->map(fn (string $name) => "{$s->value}.{$name}"))->all();
    }

    /** Shown on the privacy page while this service is on. */
    public function privacyNote(): string
    {
        return match ($this) {
            self::SslCommerz, self::PayStation, self::AamarPay, self::ShurjoPay => __(':company: takes online payments. It gets your name, mobile number, email, address and the amount. We never see your card number or PIN.', ['company' => $this->label()]),
            self::BkashOnline => __('bKash: takes online payments. It gets your order number and the amount. We never see your PIN.'),
            self::BdCourier => __('BD Courier: tells us about earlier deliveries to a mobile number, to stop fake orders. It gets your mobile number.'),
            self::Facebook => __('Facebook (Meta): measures our ads, only if you allow it. It gets the pages and products you look at, your IP address and browser type, and with an order your mobile number and email in scrambled form.'),
            self::Sms => __('sms.net.bd: sends sign-in codes. It gets your mobile number.'),
            self::Google => __('Google: signs you in if you choose it. It tells us your name and email address.'),
        };
    }
}
