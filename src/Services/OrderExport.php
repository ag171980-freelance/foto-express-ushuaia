<?php
declare(strict_types=1);

namespace App\Services;

use ZipArchive;

/** Lista de pedidos en Excel o en PDF. Quien lo pide se encarga de borrar el archivo temporal. */
final class OrderExport
{
    /** Título, ancho y formato de cada columna del Excel: '' texto, 'date' fecha y hora, 'int' cantidad, 'money' pesos, 'wrap' varios renglones. */
    private const EXCEL = [
        ['Pedido', 10, ''], ['Fecha', 17, 'date'], ['Estado', 19, ''], ['Cliente', 26, ''], ['DNI', 11, ''], ['Teléfono', 18, ''], ['Correo', 30, ''],
        ['Productos', 52, 'wrap'], ['Unidades', 10, 'int'], ['Entrega', 34, 'wrap'], ['Urgente', 9, ''], ['Medio de pago', 28, ''], ['Cobrado el', 17, 'date'],
        ['Total', 13, 'money'], ['Nota interna', 40, 'wrap'],
    ];
    private const STYLES = ['' => 0, 'date' => 2, 'int' => 0, 'money' => 3, 'wrap' => 4];

    public function __construct(private Settings $settings)
    {
    }

    /** @param array[] $orders Con sus productos en 'items' */
    public function excel(array $orders): string
    {
        $rows = array_map(static fn ($o) => [
            $o['number'], $o['created_at'], $o['state']->label(), "{$o['first_name']} {$o['last_name']}", $o['dni'], $o['phone'], $o['email'],
            self::products($o), (int) $o['units'], self::delivery($o), $o['is_urgent'] ? 'Sí' : '', PaymentMethods::NAMES[$o['payment_method']], $o['paid_at'],
            (int) $o['total'], $o['internal_note'],
        ], $orders);

        $sheet = '';
        foreach ([array_column(self::EXCEL, 0), ...$rows] as $r => $row) {
            $sheet .= '<row r="' . ($r + 1) . '">';
            foreach ($row as $c => $value) {
                $sheet .= self::cell(chr(65 + $c) . ($r + 1), $value, $r === 0 ? 'head' : self::EXCEL[$c][2]);
            }
            $sheet .= '</row>';
        }
        $columns = '';
        foreach (self::EXCEL as $c => [, $width]) {
            $columns .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . "\" width=\"$width\" customWidth=\"1\"/>";
        }
        $range = 'A1:' . chr(64 + count(self::EXCEL)) . (count($rows) + 1);
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $package = 'http://schemas.openxmlformats.org/package/2006';
        $type = 'application/vnd.openxmlformats-officedocument.spreadsheetml';
        $files = [
            '[Content_Types].xml' => "<Types xmlns=\"$package/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/>"
                . "<Override PartName=\"/xl/workbook.xml\" ContentType=\"$type.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"$type.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"$type.styles+xml\"/></Types>",
            '_rels/.rels' => "<Relationships xmlns=\"$package/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "<workbook xmlns=\"$main\" xmlns:r=\"$rel\"><sheets><sheet name=\"Pedidos\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => "<Relationships xmlns=\"$package/relationships\"><Relationship Id=\"rId1\" Type=\"$rel/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$rel/styles\" Target=\"styles.xml\"/></Relationships>",
            'xl/styles.xml' => "<styleSheet xmlns=\"$main\"><numFmts count=\"2\"><numFmt numFmtId=\"164\" formatCode=\"dd/mm/yyyy\\ hh:mm\"/><numFmt numFmtId=\"165\" formatCode=\"&quot;$&quot;\\ #,##0\"/></numFmts>"
                . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FFEDEDED"/></patternFill></fill></fills>'
                . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders><cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs><cellXfs count="5">'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top"/></xf>'
                . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
                . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment horizontal="left" vertical="top"/></xf>'
                . '<xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1" applyAlignment="1"><alignment vertical="top"/></xf>'
                . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf></cellXfs></styleSheet>',
            'xl/worksheets/sheet1.xml' => "<worksheet xmlns=\"$main\"><sheetViews><sheetView workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" activePane=\"bottomLeft\" state=\"frozen\"/></sheetView></sheetViews>"
                . "<cols>$columns</cols><sheetData>$sheet</sheetData><autoFilter ref=\"$range\"/></worksheet>",
        ];
        $file = tempnam(ROOT . '/storage', 'exp');
        $zip = new ZipArchive();
        if ($zip->open($file, ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('No se pudo crear el Excel.');
        }
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $xml . $content);
        }
        if (!$zip->close()) {
            throw new \RuntimeException('No se pudo guardar el Excel.');
        }
        return $file;
    }

    /** @param array[] $orders Con sus productos en 'items' */
    public function pdf(array $orders, string $label): string
    {
        $paid = array_filter($orders, static fn ($o) => $o['paid_at'] && $o['state'] !== OrderStatus::Cancelled);
        $table = new PdfTable(
            $this->settings->get('name') . ": $label",
            plural(count($orders), 'pedido', 'pedidos') . '. Cobrado, sin los cancelados: ' . money(array_sum(array_column($paid, 'total'))) . '. Lista del ' . date_es(date('Y-m-d H:i'), true) . '.',
            [['Pedido', 48], ['Fecha', 54], ['Cliente', 110], ['Teléfono', 78], ['Productos', 212], ['Entrega', 60], ['Pago', 88], ['Estado', 78], ['Total', 58, true]],
            $this->logo()
        );
        $file = tempnam(ROOT . '/storage', 'exp');
        file_put_contents($file, $table->build(array_map(static fn ($o) => [
            $o['number'], date("d/m/Y\nH:i", strtotime($o['created_at'])), "{$o['first_name']} {$o['last_name']}", $o['phone'], self::products($o),
            ($o['is_pickup'] ? 'Retiro' : 'Envío') . ($o['is_urgent'] ? "\nUrgente" : ''),
            PaymentMethods::NAMES[$o['payment_method']] . "\n" . ($o['paid_at'] ? 'Cobrado ' . date('d/m/Y', strtotime($o['paid_at'])) : 'Sin cobrar'),
            $o['state']->label(), money((int) $o['total']),
        ], $orders)));
        return $file;
    }

    private static function products(array $order): string
    {
        return implode("\n", array_map(static fn ($i) => "{$i['quantity']} × {$i['name']}" . ($i['details'] !== '' ? ", {$i['details']}" : ''), $order['items']));
    }

    private static function delivery(array $order): string
    {
        return $order['is_pickup'] ? $order['shipping_name'] : "{$order['shipping_name']}: " . implode(', ', array_filter([$order['address'], $order['city'], $order['zip'], $order['province']]));
    }

    private static function cell(string $ref, string|int|null $value, string $format): string
    {
        if ($value === null || $value === '') {
            return '';
        }
        $style = $format === 'head' ? 1 : self::STYLES[$format];
        if ($format === 'date') {   // Excel cuenta los días desde el 30/12/1899
            $value = round((strtotime("$value UTC") / 86400) + 25569, 6);
        }
        if (!is_string($value)) {
            return "<c r=\"$ref\" s=\"$style\"><v>$value</v></c>";
        }
        // Como texto: aunque un cliente escriba una fórmula, Excel no la ejecuta.
        $text = htmlspecialchars((string) preg_replace('/[^\x{9}\x{A}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $value), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        return "<c r=\"$ref\" s=\"$style\" t=\"inlineStr\"><is><t xml:space=\"preserve\">$text</t></is></c>";
    }

    /** Logo de la tienda en JPEG, con fondo blanco. Vacío si no hay o no se puede leer. */
    private function logo(): string
    {
        $path = (string) $this->settings->get('logo');
        $file = PUBLIC_DIR . '/' . $path;
        $source = $path !== '' && is_file($file) ? @imagecreatefromstring((string) file_get_contents($file)) : false;
        if (!$source) {
            return '';
        }
        $size = 240;
        $scale = $size / max(imagesx($source), imagesy($source));
        [$width, $height] = [(int) round(imagesx($source) * $scale), (int) round(imagesy($source) * $scale)];
        $canvas = imagecreatetruecolor($size, $size);
        imagefill($canvas, 0, 0, (int) imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $source, intdiv($size - $width, 2), intdiv($size - $height, 2), 0, 0, $width, $height, imagesx($source), imagesy($source));
        ob_start();
        imagejpeg($canvas, null, 90);
        return (string) ob_get_clean();
    }
}
