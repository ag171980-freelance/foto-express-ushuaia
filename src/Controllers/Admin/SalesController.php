<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Request;
use App\Core\Response;
use App\Repositories\SalesReportRepository;
use App\Services\SalesPeriod;

final class SalesController extends AdminController
{
    public function __construct(private SalesReportRepository $report)
    {
    }

    public function index(Request $request): Response
    {
        $period = SalesPeriod::fromInput($request->query('periodo'), $request->query('desde'), $request->query('hasta'));
        $summary = $this->report->summary($period);
        return $this->page('sales', 'Ventas', 'ventas', $this->report->sales($period, $summary['count'], (int) $request->query('pag', '1')) + [
            'period' => $period,
            'summary' => $summary,
            'pending' => $this->report->pending(),
            'timeline' => $this->report->timeline($period),
            'methods' => $this->report->byPaymentMethod($period),
            'products' => $this->report->topProducts($period),
        ]);
    }
}
