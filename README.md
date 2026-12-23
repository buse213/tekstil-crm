# Tekstil CRM

Toptan satış yapan bir tekstil üreticisi için **müşteri, fırsat, numune, teklif ve satış takibi** uygulaması. Onaylanan teklif tek tıkla [Tekstil ERP](https://github.com/buse213/tekstil-erp)'de satış siparişine dönüşür. CRM ile ERP'nin birlikte nasıl çalıştığını öğrenmek için Laravel ile geliştirildi.

![Panel](docs/panel.png)

> Lidya Dokuma kurgusal bir firmadır. Ekranlardaki bütün veriler örnektir.

## Süreç

```mermaid
flowchart LR
    subgraph CRM["Tekstil CRM"]
        A[Müşteri adayı] --> B[Fırsat] --> C[Numune] --> D[Teklif] --> E[Onay]
    end
    subgraph ERP["Tekstil ERP"]
        F[Satış siparişi] --> G[Sevkiyat] --> H[Fatura]
    end
    E -- REST API --> F
    F -- Sipariş no --> E
```

## Özellikler

- **Müşteriler:** İlgili kişiler, durum takibi, unvan veya vergi no ile arama
- **Kanban:** Fırsatlar sürüklenerek aşama değiştirir
- **Numuneler:** Kumaş, renk, gönderim tarihi ve müşteri onayı
- **Teklifler:** Çok kalemli, ERP ürün listesinden SKU seçimi, toplam sunucuda hesaplanır
- **Aktiviteler:** Arama, toplantı ve notlar. Geciken hatırlatmalar panelde görünür
- **Satış paneli:** Açık fırsatlar, bu ay kazanılanlar, kazanma oranı

## İş kuralları

1. Teklif yalnızca taslakken değiştirilebilir. Sırası: Taslak → Gönderildi → Onaylandı veya Reddedildi.
2. Teklif onaylanınca fırsat **Kazanıldı**, aday müşteri **Aktif** olur.
3. Bir fırsatın en fazla bir onaylı teklifi olabilir.
4. Onaylı teklifi olan müşteri veya fırsat silinemez.

## Roller

| Rol | Yapabildiği | Deneme kullanıcısı |
|---|---|---|
| Satışçı | Yalnızca kendi müşterileri ve onlara bağlı kayıtlar | `satisci@example.com` |
| Yönetici | Bütün kayıtlar, müşteri atama, müşteri ve fırsat silme, kullanıcı listesi | `yonetici@example.com` |

İkisinin de şifresi `password`. Yetki hem ekranda hem adreste kontrol edilir.

## ERP bağlantısı

| İstek | Görevi |
|---|---|
| `GET /api/products` | Satılabilir ürünleri SKU ve KDV hariç fiyatla getirir |
| `POST /api/sales-orders` | Onaylı tekliften satış siparişi açar |

- **Tek sipariş:** ERP teklif numarasını benzersiz tutar. Aynı teklif tekrar gönderilse de ikinci sipariş açılmaz.
- **Müşteri eşleştirme:** Vergi numarasıyla yapılır, müşteri ERP'de yoksa açılır.
- **Güvenlik:** İstekler gizli anahtarla (Bearer token) doğrulanır.
- **ERP kapalıysa:** CRM çalışmaya devam eder, teklif sonra gönderilebilir.
- **Sınır:** ERP yalnızca TRY, adet ve SKU'lu kalemleri kabul eder.

## Ekranlar

**Fırsatlar (Kanban)**

![Kanban](docs/kanban.png)

**ERP'ye gönderilmiş teklif**

![Teklif](docs/teklif.png)

**Fırsat detayı: numuneler ve teklifler**

![Fırsat](docs/firsat.png)

## Kurulum

Gerekenler: PHP 8.2+, Composer, MySQL veya MariaDB.

```bash
git clone https://github.com/buse213/tekstil-crm.git
cd tekstil-crm
composer install
cp .env.example .env
php artisan key:generate
```

`tekstil_crm` adında boş bir veritabanı oluştur ve `.env` dosyasını düzenle:

```env
APP_NAME="Lidya CRM"
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=tekstil_crm
DB_USERNAME=root
DB_PASSWORD=
```

```bash
php artisan migrate --seed
php artisan serve
```

Uygulama `http://127.0.0.1:8000` adresinde açılır.

### ERP'yi bağlamak (isteğe bağlı)

1. [Tekstil ERP](https://github.com/buse213/tekstil-erp)'yi kur.
2. Bir anahtar üret: `php -r "echo bin2hex(random_bytes(32));"`
3. Anahtarı ERP'nin `.env` dosyasına `CRM_API_TOKEN`, CRM'inkine `ERP_TOKEN` olarak yaz.
4. ERP'yi ayrı bir terminalde başlat: `php artisan serve --port=8001`

## Testler

```bash
php artisan test
```

Yetkiler, teklif akışı, panel toplamları ve ERP'ye gönderim test edilir. Testler bellekte çalışan SQLite kullanır, gerçek ERP'ye istek atmaz.

## Kapsam dışı

- Kullanıcı ekleme ve düzenleme ekranı
- Teklifin PDF çıktısı ve e-posta ile gönderimi
- ERP'deki sevkiyat ve fatura durumunun CRM'e dönmesi
- Dövizli tekliflerin ERP'ye aktarılması

## Teknolojiler

PHP, Laravel 12, MySQL, Blade, Bootstrap 5, PHPUnit
