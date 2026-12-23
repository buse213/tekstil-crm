<?php

namespace App\Services;

use App\Models\Quote;
use App\Models\QuoteItem;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ErpClient
{
    // ERP kapalıysa boş liste döner, teklif ekranı yine çalışır
    public function products(): array
    {
        if ($cached = Cache::get('erp.products')) {
            return $cached;
        }

        try {
            $products = $this->http()->get('/products')->throw()->json('data') ?? [];
        } catch (ConnectionException|RequestException $e) {
            report($e);

            return [];
        }

        Cache::put('erp.products', $products, now()->addMinutes(5));

        return $products;
    }

    // Siparişi açar, ERP sipariş numarasını döndürür
    public function createOrder(Quote $quote): string
    {
        $this->assertSendable($quote);
        $customer = $quote->opportunity->customer;

        try {
            $response = $this->http()->post('/sales-orders', [
                'external_ref' => $quote->quote_number, // tekrar gönderilirse ERP aynı siparişi döndürür
                'customer' => [
                    'name' => $customer->company_name,
                    'tax_number' => $customer->tax_number,
                    'city' => $customer->city,
                ],
                'items' => $quote->items->map(fn (QuoteItem $item) => [
                    'sku' => $item->sku,
                    'quantity' => (int) $item->quantity,
                    'unit_price' => $item->unit_price,
                ])->all(),
            ]);
        } catch (ConnectionException $e) {
            report($e);

            throw new DomainException('ERP\'ye ulaşılamadı. Çalıştığından emin olup tekrar dene.');
        }

        if ($response->failed() || ! $response->json('number')) {
            throw new DomainException('ERP siparişi kabul etmedi: '.($response->json('message') ?? "HTTP {$response->status()}"));
        }

        return $response->json('number');
    }

    // ERP yalnızca TL, adet ve SKU ile çalışır
    private function assertSendable(Quote $quote): void
    {
        $error = match (true) {
            $quote->status !== 'onaylandi' => 'Yalnızca onaylı teklif gönderilebilir.',
            $quote->currency !== 'TRY' => 'ERP yalnızca TRY teklif kabul ediyor.',
            ! $quote->opportunity->customer->tax_number => 'Önce müşterinin vergi numarasını gir.',
            $quote->items->contains(fn (QuoteItem $item) => ! $item->sku) => 'Tüm kalemlerde ERP ürün kodu (SKU) olmalı.',
            $quote->items->contains(fn (QuoteItem $item) => $item->unit !== 'adet' || fmod((float) $item->quantity, 1) !== 0.0) => 'Miktarlar tam sayı ve birim adet olmalı.',
            $quote->items->contains(fn (QuoteItem $item) => (float) $item->unit_price <= 0) => 'Birim fiyat sıfırdan büyük olmalı.',
            default => null,
        };

        if ($error) {
            throw new DomainException($error);
        }
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl((string) config('services.erp.url'))
            ->withToken((string) config('services.erp.token'))
            ->acceptJson()
            ->connectTimeout(3)
            ->timeout(15);
    }
}
