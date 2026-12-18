# trendyol-hepsiburada-php

[![test](https://github.com/muhafiz01/trendyol-hepsiburada-php/actions/workflows/test.yml/badge.svg)](https://github.com/muhafiz01/trendyol-hepsiburada-php/actions/workflows/test.yml)

Trendyol ve Hepsiburada API'leri için bağımlılıksız PHP kütüphanesi: ürün listeleme, stok ve fiyat güncelleme, sipariş çekme.

*Dependency-free PHP client for the Trendyol and Hepsiburada marketplace APIs. [English below](#english).*

- PHP 8.1+, yalnızca `curl` ve `json` eklentileri
- Sayfalama, toplu gönderim sınırları (Trendyol 1000, Hepsiburada 4000) ve kimlik doğrulama hazır
- Hata olursa HTTP kodu ve yanıt gövdesiyle `Pazaryeri\ApiException`

## Kurulum

```bash
composer require muhafiz01/trendyol-hepsiburada-php
```

Composer kullanmıyorsanız `src/` klasöründeki dört dosyayı `require` etmeniz yeterli.

## Trendyol

API bilgileri: Satıcı Paneli → Hesap Bilgilerim → Entegrasyon Bilgileri.

```php
use Pazaryeri\Trendyol;

$ty = new Trendyol('SATICI_ID', 'API_KEY', 'API_SECRET');

// Tüm onaylı ürünler (sayfaları kendisi gezer)
foreach ($ty->allProducts() as $urun) {
    echo $urun['title'], PHP_EOL;
}

// Stok ve fiyat güncelle (1000'erli gönderilir)
$sonuc = $ty->updatePriceAndInventory([
    ['barcode' => '8690000000001', 'quantity' => 12, 'salePrice' => 199.90, 'listPrice' => 249.90],
    ['barcode' => '8690000000002', 'quantity' => 0],
]);
$durum = $ty->batchStatus($sonuc[0]['batchRequestId']);

// Son 3 günün yeni siparişleri
$siparisler = $ty->orders([
    'status' => 'Created',
    'startDate' => (time() - 3 * 86400) * 1000,
    'endDate' => time() * 1000,
    'size' => 200,
]);
```

Test ortamı için 4. parametreye `true` verin: `new Trendyol(..., stage: true)`.

## Hepsiburada

`user` = Hepsiburada'nın verdiği entegratör kullanıcı adı (User-Agent olarak gönderilir, zorunlu).

```php
use Pazaryeri\Hepsiburada;

$hb = new Hepsiburada('MERCHANT_ID', 'SERVIS_ANAHTARI', 'entegrator_kullanici_adi');

foreach ($hb->allListings() as $ilan) {
    echo $ilan['hepsiburadaSku'], ' → ', $ilan['availableStock'], PHP_EOL;
}

$hb->uploadStock([['hepsiburadaSku' => 'HBV0000ABCDE', 'availableStock' => 7]]);
$hb->uploadPrice([['hepsiburadaSku' => 'HBV0000ABCDE', 'price' => 149.90]]);
```

Test (SIT) ortamı için: `new Hepsiburada(..., test: true)`.

## Durum

| Metot | Canlı hesapta denendi |
|---|---|
| Trendyol `products`, `allProducts`, `updatePriceAndInventory`, `orders` | Evet |
| Trendyol `batchStatus` | Henüz değil |
| Hepsiburada `listings`, `allListings`, `uploadStock` | Evet |
| Hepsiburada `uploadPrice` | Henüz değil |

Denediyseniz ya da hata bulduysanız issue açın; katkılar memnuniyetle kabul edilir.

## Test

```bash
composer test
```

Ağa çıkmaz; isteklerin adresini, başlıklarını ve toplu gönderim bölmesini sahte bir istemciyle doğrular. Kendi HTTP katmanınızı kullanmak için son parametreye `fn($method, $url, $headers, $body) => [$status, $responseBody]` biçiminde bir fonksiyon verebilirsiniz.

---

## English

Small, dependency-free PHP 8.1+ client for two Turkish marketplaces.

```php
$ty = new Pazaryeri\Trendyol('SELLER_ID', 'API_KEY', 'API_SECRET');
foreach ($ty->allProducts() as $p) { /* ... */ }
$ty->updatePriceAndInventory([['barcode' => '869...', 'quantity' => 5]]);

$hb = new Pazaryeri\Hepsiburada('MERCHANT_ID', 'SECRET_KEY', 'integrator_username');
$hb->uploadStock([['hepsiburadaSku' => 'HBV...', 'availableStock' => 5]]);
```

Handles auth headers, pagination and batch limits. Errors throw `Pazaryeri\ApiException` with `status` and raw `body`. MIT licensed.
