<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\CategoryRepository;
use App\Repositories\ProductRepository;
use App\Services\MediaUploader;
use DomainException;

final class ProductController extends AdminController
{
    private const EMPTY_PRODUCT = [
        'id' => 0, 'category_id' => 0, 'kind' => 'item', 'slug' => '', 'name' => '', 'price' => '', 'description' => '', 'specs' => '',
        'ready_hours' => 24, 'position' => 0, 'is_active' => 1, 'photo_mode' => 'none', 'photos_per_unit' => 0, 'option_label' => 'Color',
        'width_cm' => 0, 'height_cm' => 0, 'window_width_cm' => 0, 'window_height_cm' => 0, 'pack_size' => 1, 'is_lustre_only' => 0, 'has_volume_discount' => 0, 'skips_minimum' => 0, 'note_label' => '',
        'images' => [], 'options' => [],
    ];

    public function __construct(private ProductRepository $products, private CategoryRepository $categories, private MediaUploader $media)
    {
    }

    public function index(Request $request): Response
    {
        $selected = $this->categories->bySlug($request->query('categoria'));
        return $this->page('products', 'Productos', 'productos', [
            'products' => $this->products->everything($selected['id'] ?? null),
            'categories' => $this->categories->all(),
            'selected' => $selected,
        ]);
    }

    public function create(Request $request): Response
    {
        $kind = $request->query('tipo') === 'tamano' ? 'print' : 'item';
        $category = $this->categories->bySlug($request->query('categoria'));
        return $this->form(['kind' => $kind, 'category_id' => $category['id'] ?? 0] + self::EMPTY_PRODUCT);
    }

    public function edit(Request $request, int $id): Response
    {
        return $this->form($this->product($id));
    }

    public function save(Request $request, int $id): Response
    {
        $current = $id ? $this->product($id) : ['kind' => $request->input('kind') === 'print' ? 'print' : 'item'] + self::EMPTY_PRODUCT;
        $data = $this->read($request, $current);
        $options = $current['kind'] === 'print' ? [] : $this->readOptions($request);
        $validator = $this->validate($data, $options);

        $newImages = [];
        try {
            if (!$validator->fails()) {
                foreach ($request->fileList('images') as $file) {
                    $newImages[] = $this->media->store($file);
                }
            }
        } catch (DomainException $e) {
            array_map($this->media->delete(...), $newImages);
            $validator->check('images', false, $e->getMessage());
        }
        if ($validator->fails()) {
            return $this->form(['options' => $options] + $data + $current, $validator->errors());
        }

        $data['slug'] = $current['slug'] ?: unique_slug($data['name'], 'producto', $this->products->slugExists(...));
        $id = $this->products->save($id, $data, $options);
        foreach ($request->inputArray('remove_images') as $imageId) {
            $this->media->delete((string) $this->products->removeImage($id, (int) $imageId));
        }
        foreach ($newImages as $path) {
            $this->products->addImage($id, $path);
        }
        return $this->back("/admin/productos/$id", 'Guardaste el producto.');
    }

    public function toggle(Request $request, int $id): Response
    {
        $product = $this->product($id);
        $this->products->setActive($id, !$product['is_active']);
        return $this->back($this->listPath($request->input('categoria')), $product['is_active'] ? "Ocultaste {$product['title']}." : "{$product['title']} ya se ve en la tienda.");
    }

    public function delete(Request $request, int $id): Response
    {
        $product = $this->product($id);
        $this->products->delete($id);
        foreach ($product['images'] as $image) {
            $this->media->delete($image['path']);
        }
        return $this->back($this->listPath($product['category_slug']), "Borraste {$product['title']}.", 'info');
    }

    private function form(array $product, array $errors = []): Response
    {
        $title = $product['id'] ? 'Editar producto' : ($product['kind'] === 'print' ? 'Nuevo tamaño de copia' : 'Nuevo producto');
        return $this->page('product', $title, 'productos', [
            'product' => $product,
            'categories' => $this->categories->all(),
            'errors' => $errors,
        ]);
    }

    /** El listado, con la categoría que se estaba mirando. */
    private function listPath(string $categorySlug): string
    {
        return '/admin/productos' . ($categorySlug !== '' ? '?categoria=' . rawurlencode($categorySlug) : '');
    }

    private function product(int $id): array
    {
        return $this->products->find($id) ?? throw HttpException::notFound();
    }

    private function read(Request $request, array $current): array
    {
        $data = [
            'category_id' => $request->inputInt('category_id'),
            'kind' => $current['kind'],
            'name' => mb_substr($request->input('name'), 0, 120),
            'price' => $request->inputInt('price', -1),
            'ready_hours' => max(0, $request->inputInt('ready_hours')),
            'position' => max(0, $request->inputInt('position')),
            'is_active' => (int) $request->inputBool('is_active'),
            'description' => str_replace("\r", '', $request->input('description')),
            'specs' => str_replace("\r", '', $request->input('specs')),
            'window_width_cm' => 0, 'window_height_cm' => 0, 'pack_size' => 1, 'is_lustre_only' => 0,
            'has_volume_discount' => (int) $request->inputBool('has_volume_discount'),
            'skips_minimum' => (int) $request->inputBool('skips_minimum'),
            'width_cm' => 0, 'height_cm' => 0, 'photos_per_unit' => 0, 'option_label' => '', 'note_label' => '',
        ];
        if ($current['kind'] === 'print') {
            $cm = static fn (string $key): float => max(0, (float) str_replace(',', '.', $request->input($key)));
            return [
                'photo_mode' => 'each',
                'width_cm' => $cm('width_cm'),
                'height_cm' => $cm('height_cm'),
                'window_width_cm' => $cm('window_width_cm'),
                'window_height_cm' => $cm('window_height_cm'),
                'pack_size' => $request->inputInt('pack_size', 1),
                'is_lustre_only' => (int) $request->inputBool('is_lustre_only'),
            ] + $data;
        }
        $mode = $request->input('photo_mode');
        return [
            'photo_mode' => in_array($mode, ['none', 'each', 'fixed'], true) ? $mode : 'none',
            'photos_per_unit' => $mode === 'fixed' ? $request->inputInt('photos_per_unit') : 0,
            'option_label' => mb_substr($request->input('option_label'), 0, 40),
            'note_label' => mb_substr($request->input('note_label'), 0, 60),
        ] + $data;
    }

    /** @return array[] Opciones con nombre; el precio vacío queda en null (cuesta lo mismo que el producto). */
    private function readOptions(Request $request): array
    {
        $prices = $request->inputArray('option_price');
        $options = [];
        foreach ($request->inputArray('option_name') as $i => $label) {
            $label = mb_substr(trim((string) $label), 0, 60);
            $price = trim((string) ($prices[$i] ?? ''));
            if ($label !== '') {
                $options[$label] = ['label' => $label, 'price' => ctype_digit($price) ? (int) $price : null];
            }
        }
        return array_values($options);
    }

    private function validate(array $data, array $options): Validator
    {
        $isPrint = $data['kind'] === 'print';
        return (new Validator())
            ->check('name', $data['name'] !== '', 'Escribí el nombre.')
            ->check('price', $data['price'] >= 0 && $data['price'] < 100_000_000, 'Escribí el precio, sin puntos ni centavos.')
            ->check('category_id', in_array($data['category_id'], array_map('intval', array_column($this->categories->all(), 'id')), true), 'Elegí la categoría.')
            ->check('width_cm', !$isPrint || ($data['width_cm'] > 0 && $data['height_cm'] > 0 && max($data['width_cm'], $data['height_cm']) < 1000), 'Escribí el ancho y el alto en centímetros.')
            ->check('window_width_cm', ($data['window_width_cm'] > 0) === ($data['window_height_cm'] > 0)
                && (!$data['window_width_cm'] || ($data['window_width_cm'] < $data['width_cm'] && $data['window_height_cm'] < $data['height_cm'])), 'Completá los dos lados de la imagen, más chicos que la foto. Sin marco, dejá 0.')
            ->check('pack_size', $data['pack_size'] >= 1 && $data['pack_size'] <= 100, 'Escribí de a cuántas se vende. Si es de a una, 1.')
            ->check('photos_per_unit', $data['photo_mode'] !== 'fixed' || ($data['photos_per_unit'] >= 1 && $data['photos_per_unit'] <= 100), 'Escribí cuántas fotos lleva.')
            ->check('option_label', !$options || $data['option_label'] !== '', 'Escribí qué se elige: Color, Tamaño, etc.');
    }
}
