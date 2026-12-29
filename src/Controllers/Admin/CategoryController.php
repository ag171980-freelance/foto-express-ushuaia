<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Validator;
use App\Repositories\CategoryRepository;

final class CategoryController extends AdminController
{
    public function __construct(private CategoryRepository $categories)
    {
    }

    public function index(): Response
    {
        return $this->page('categories', 'Categorías', 'categorias', ['categories' => $this->categories->all()]);
    }

    public function create(): Response
    {
        return $this->form(['id' => 0, 'name' => '', 'intro' => '', 'position' => $this->categories->nextPosition(), 'total_count' => 0]);
    }

    public function edit(Request $request, int $id): Response
    {
        return $this->form($this->category($id));
    }

    public function save(Request $request, int $id): Response
    {
        $current = $id ? $this->category($id) : ['id' => 0, 'slug' => '', 'total_count' => 0];
        $data = [
            'name' => $request->input('name'),
            'intro' => $request->input('intro'),
            'position' => $request->inputInt('position', -1),
        ];
        $validator = (new Validator())
            ->check('name', $data['name'] !== '' && mb_strlen($data['name']) <= 80, 'Escribí el nombre, de hasta 80 letras.')
            ->check('intro', mb_strlen($data['intro']) <= 255, 'Es demasiado larga: hasta 255 letras.')
            ->check('position', $data['position'] >= 0 && $data['position'] < 10_000, 'Escribí un número, por ejemplo 1.');
        if ($validator->fails()) {
            return $this->form($data + $current, $validator->errors());
        }
        // La dirección no cambia al renombrar, para no romper enlaces ya compartidos.
        $data['slug'] = $current['slug'] ?: unique_slug($data['name'], 'categoria', $this->categories->slugExists(...));
        $this->categories->save($id, $data);
        return $this->back('/admin/categorias', 'Guardaste la categoría.');
    }

    public function delete(Request $request, int $id): Response
    {
        $category = $this->category($id);
        if (!$this->categories->deleteIfEmpty($id)) {
            return $this->back("/admin/categorias/$id", 'No se borró: todavía tiene productos. Movelos a otra categoría o borralos primero.', 'error');
        }
        return $this->back('/admin/categorias', "Borraste {$category['name']}.", 'info');
    }

    private function form(array $category, array $errors = []): Response
    {
        return $this->page('category', $category['id'] ? 'Editar categoría' : 'Nueva categoría', 'categorias', [
            'category' => $category,
            'errors' => $errors,
        ]);
    }

    private function category(int $id): array
    {
        return $this->categories->find($id) ?? throw HttpException::notFound();
    }
}
