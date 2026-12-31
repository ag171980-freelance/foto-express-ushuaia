<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\View;
use App\Repositories\CategoryRepository;
use App\Repositories\ContentRepository;
use App\Repositories\ProductRepository;
use App\Repositories\SalesRepository;
use App\Services\DesignModels;
use App\Services\GoogleReviews;
use App\Services\ShopData;

/** Páginas de la tienda. */
final class ShopController
{
    private const PER_PAGE = 24;

    public function __construct(
        private View $view,
        private ProductRepository $products,
        private CategoryRepository $categories,
        private SalesRepository $sales,
        private ContentRepository $content,
        private ShopData $shopData,
        private GoogleReviews $google,
        private DesignModels $designs
    ) {
    }

    public function home(): Response
    {
        $prints = $this->products->prints();
        $popular = $prints;
        usort($popular, static fn ($a, $b) => $a['position'] <=> $b['position']);
        return $this->page('shop/home', [
            'title' => 'Impresión de fotos en ' . setting('city'),
            'description' => 'Subí tus fotos, elegí el tamaño y retiralas en nuestra sucursal. Impresas en minutos en papel fotográfico, brillo o lustre.',
            'page' => 'home',
            'featured' => array_slice($popular, 0, 3),
            'hasPrints' => $prints !== [],
            'tiers' => $this->sales->volumeDiscounts(),
            'maxPercent' => $this->sales->maxVolumePercent(),
            'zones' => $this->sales->shippingZones(),
            'faqs' => $this->content->faqs(onlyHome: true),
            'hasReviews' => $this->google->isEnabled(),
        ]);
    }

    public function category(Request $request, string $slug): Response
    {
        $category = $this->categories->bySlug($slug) ?? throw HttpException::notFound();
        $sort = $request->query('orden', 'popularidad');
        $sort = in_array($sort, ProductRepository::sortKeys(), true) ? $sort : 'popularidad';
        $all = $this->products->activeInCategory((int) $category['id'], $sort, 500);
        $pages = max(1, (int) ceil(count($all) / self::PER_PAGE));
        $page = max(1, min($pages, (int) $request->query('pag', '1')));
        return $this->page('shop/category', [
            'title' => $category['name'],
            'description' => $category['intro'],
            'page' => 'category',
            'category' => $category,
            'categories' => $this->categories->all(),
            'products' => array_slice($all, ($page - 1) * self::PER_PAGE, self::PER_PAGE),
            'total' => count($all),
            'sort' => $sort,
            'pageNumber' => $page,
            'pages' => $pages,
            'maxPercent' => $this->sales->maxVolumePercent(),
        ]);
    }

    /** Configurador de copias. Sin tamaño en la dirección, abre el más pedido. */
    public function prints(Request $request, string $slug = ''): Response
    {
        $prints = $this->products->prints();
        if ($slug === '') {
            usort($prints, static fn ($a, $b) => $a['position'] <=> $b['position']);
        } else {
            $prints = array_values(array_filter($prints, static fn ($p) => $p['slug'] === $slug));
        }
        $product = $prints[0] ?? throw HttpException::notFound();
        return $this->page('shop/prints', [
            'title' => $product['title'],
            'description' => "Subí tus fotos y pedí copias {$product['name']} por " . money((int) $product['price']) . ' cada una.',
            'page' => 'prints',
            'product' => $product,
            'currentCategory' => $product['category_slug'],
        ]);
    }

    public function product(Request $request, string $slug): Response
    {
        $product = $this->products->activeBySlug($slug) ?? throw HttpException::notFound();
        if ($product['kind'] === 'print') {
            return Response::redirect($product['path']);
        }
        $related = array_filter(
            $this->products->activeInCategory((int) $product['category_id'], 'popularidad', 5),
            static fn ($p) => $p['id'] !== $product['id']
        );
        $description = array_values(array_filter(array_map('trim', explode("\n", $product['description']))));
        return $this->page('shop/product', [
            'title' => $product['title'],
            'description' => $description[0] ?? $product['title'],
            'page' => 'product',
            'product' => $product,
            'design' => $this->designs->for($slug),
            'lead' => $description[0] ?? '',
            'details' => array_slice($description, 1),
            'related' => array_slice($related, 0, 4),
            'tiers' => $this->sales->volumeDiscounts(),
            'maxPercent' => $this->sales->maxVolumePercent(),
            'currentCategory' => $product['category_slug'],
        ]);
    }

    public function shipping(): Response
    {
        return $this->page('shop/shipping', [
            'title' => has_shipping() ? 'Envíos y retiro' : 'Retiro en sucursal',
            'description' => (string) setting('shipping_lead'),
            'page' => 'shipping',
            'zones' => $this->sales->shippingZones(),
            'readyTimes' => $this->pairs((string) setting('ready_times')),
        ], full: false);
    }

    public function help(): Response
    {
        return $this->page('shop/help', [
            'title' => 'Ayuda',
            'description' => 'Cómo pedir, cómo mandarnos tus fotos, pagos, retiro y calidad de impresión.',
            'page' => 'help',
            'faqs' => $this->content->faqs(),
        ], full: false);
    }

    /** @return array<array{0: string, 1: string}> Líneas del tipo «1 hora: Más de 50 fotos». */
    private function pairs(string $text): array
    {
        $pairs = array_map(static fn ($line) => array_map('trim', explode(':', $line, 2)), explode("\n", $text));
        return array_values(array_filter($pairs, static fn ($pair) => count($pair) === 2));
    }

    private function page(string $template, array $data, bool $full = true): Response
    {
        $data['shopData'] = $this->shopData->basic() + ($full ? $this->shopData->full() : []);
        return Response::html($this->view->render($template, $data));
    }
}
