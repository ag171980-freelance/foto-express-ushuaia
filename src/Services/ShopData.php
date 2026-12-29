<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Config;
use App\Core\Session;
use App\Repositories\ProductRepository;
use App\Repositories\SalesRepository;

/** Datos que la página le pasa al JavaScript (assets/js/core/shop.js). */
final class ShopData
{
    public function __construct(
        private Settings $settings,
        private ProductRepository $products,
        private SalesRepository $sales,
        private Session $session,
        private Config $config
    ) {
    }

    /** Lo mínimo, para todas las páginas. */
    public function basic(): array
    {
        return [
            'base' => $this->config->basePath(),
            'csrf' => $this->session->csrfToken(),
            'name' => $this->settings->get('name'),
            'whatsapp' => whatsapp_url(),
            'flash' => $this->session->pullFlash(),
        ];
    }

    /** Catálogo, descuentos y envíos, para las páginas donde se compra. */
    public function full(): array
    {
        return [
            'products' => array_map($this->product(...), $this->products->active()),
            'sizes' => array_column($this->products->prints(), 'slug'),
            'tiers' => array_map(static fn ($t) => ['min' => (int) $t['min_qty'], 'percent' => (int) $t['percent']], $this->sales->volumeDiscounts()),
            'minOrder' => $this->settings->get('min_order'),
            'storeOpen' => $this->settings->get('store_open'),
            'urgent' => $this->settings->get('urgent_enabled')
                ? ['price' => $this->settings->get('urgent_price'), 'time' => $this->settings->get('urgent_time')]
                : null,
            'pickup' => ['address' => $this->settings->fullAddress(), 'hours' => $this->settings->get('hours')],
            'zones' => array_map(static fn ($z) => [
                'id' => (string) $z['id'], 'name' => $z['name'], 'detail' => $z['detail'], 'price' => (int) $z['price'],
                'from' => (int) $z['zip_from'], 'to' => (int) $z['zip_to'],
            ], $this->sales->shippingZones()),
            'shippingOther' => $this->settings->get('shipping_other'),
            'maxPhotoBytes' => PhotoStorage::maxBytes(),
        ];
    }

    private function product(array $p): array
    {
        return [
            'slug' => $p['slug'],
            'kind' => $p['kind'],
            'name' => $p['name'],
            'title' => $p['title'],
            'path' => $p['path'],
            'image' => $p['image'] ? asset($p['image']) : '',
            'price' => (int) $p['price'],
            'readyHours' => (int) $p['ready_hours'],
            'discount' => (bool) $p['has_volume_discount'],
            'photoMode' => $p['photo_mode'],
            'photosPerUnit' => (int) $p['photos_per_unit'],
            'options' => array_map(static fn ($o) => ['label' => $o['label'], 'price' => (int) ($o['price'] ?? $p['price'])], $p['options']),
            'width' => $p['width_cm'],
            'height' => $p['height_cm'],
            'polaroid' => (bool) $p['is_polaroid'],
            'matteOnly' => (bool) $p['is_matte_only'],
        ];
    }
}
