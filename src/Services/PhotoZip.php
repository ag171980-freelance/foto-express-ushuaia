<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\HttpException;
use ZipArchive;

/** ZIP con las fotos de un pedido: una carpeta por renglón y las copias en el nombre de cada foto. */
final class PhotoZip
{
    public function __construct(private PhotoStorage $photos)
    {
    }

    /** Devuelve el archivo temporal. Quien lo pide se encarga de borrarlo. */
    public function build(array $order): string
    {
        $file = tempnam(ROOT . '/storage', 'zip');
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el ZIP.');
        }
        $photosByItem = $this->photos->forOrder((int) $order['id']);
        foreach ($order['items'] as $i => $item) {
            $folder = sprintf('%d-%s', $i + 1, slugify("{$item['name']} {$item['details']}"));
            foreach ($photosByItem[$item['id']] ?? [] as $n => $photo) {
                $original = PhotoStorage::originalPath($photo);
                if (!is_file($original)) {
                    throw new HttpException(500, "Falta el archivo de la foto {$photo['original_name']}. No se armó el ZIP para que no se pierda una copia.");
                }
                $name = sprintf('%s/%03d_%s_%s', $folder, $n + 1, $photo['copies'] == 0 ? 'original' : $photo['copies'] . ($photo['copies'] == 1 ? '-copia' : '-copias'), $this->fileName($photo));
                $zip->addFile($original, $name);
                $zip->setCompressionName($name, ZipArchive::CM_STORE);   // las fotos ya están comprimidas
            }
        }
        $isEmpty = $zip->numFiles === 0;
        if (!$zip->close() || $isEmpty) {
            @unlink($file);
            throw new HttpException(404, 'Este pedido no tiene fotos guardadas.');
        }
        return $file;
    }

    /** Nombre original, con la extensión que corresponde al contenido real. */
    public function fileName(array $photo): string
    {
        return pathinfo($photo['original_name'], PATHINFO_FILENAME) . '.' . pathinfo($photo['path'], PATHINFO_EXTENSION);
    }
}
