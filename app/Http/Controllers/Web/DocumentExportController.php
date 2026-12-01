<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Bast;
use App\Models\Distribution;
use App\Models\LplpoReport;
use App\Models\PurchaseOrder;
use App\Models\Rko;
use App\Models\StockOpname;
use App\Services\Export\ArraySheetExport;
use App\Services\Export\DocumentExportData;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor PDF/XLSX dokumen operasional dengan otorisasi Policy yang sama
 * seperti halaman detail.
 */
class DocumentExportController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly DocumentExportData $data) {}

    public function purchaseOrderPdf(PurchaseOrder $purchase_order): Response
    {
        $this->authorize('view', $purchase_order);

        return $this->toPdf($this->data->purchaseOrder($purchase_order));
    }

    public function purchaseOrderXlsx(PurchaseOrder $purchase_order): BinaryFileResponse
    {
        $this->authorize('view', $purchase_order);

        return $this->toXlsx($this->data->purchaseOrder($purchase_order));
    }

    public function distributionPdf(Distribution $distribution): Response
    {
        $this->authorize('view', $distribution);

        return $this->toPdf($this->data->distribution($distribution));
    }

    public function distributionXlsx(Distribution $distribution): BinaryFileResponse
    {
        $this->authorize('view', $distribution);

        return $this->toXlsx($this->data->distribution($distribution));
    }

    public function bastPdf(Bast $bast): Response
    {
        $this->authorize('view', $bast);

        return $this->toPdf($this->data->bast($bast));
    }

    public function bastXlsx(Bast $bast): BinaryFileResponse
    {
        $this->authorize('view', $bast);

        return $this->toXlsx($this->data->bast($bast));
    }

    public function lplpoPdf(LplpoReport $lplpo_report): Response
    {
        $this->authorize('view', $lplpo_report);

        return $this->toPdf($this->data->lplpo($lplpo_report));
    }

    public function lplpoXlsx(LplpoReport $lplpo_report): BinaryFileResponse
    {
        $this->authorize('view', $lplpo_report);

        return $this->toXlsx($this->data->lplpo($lplpo_report));
    }

    public function rkoPdf(Rko $rko): Response
    {
        $this->authorize('view', $rko);

        return $this->toPdf($this->data->rko($rko));
    }

    public function rkoXlsx(Rko $rko): BinaryFileResponse
    {
        $this->authorize('view', $rko);

        return $this->toXlsx($this->data->rko($rko));
    }

    public function opnamePdf(StockOpname $stock_opname): Response
    {
        $this->authorize('view', $stock_opname);

        return $this->toPdf($this->data->opname($stock_opname));
    }

    public function opnameXlsx(StockOpname $stock_opname): BinaryFileResponse
    {
        $this->authorize('view', $stock_opname);

        return $this->toXlsx($this->data->opname($stock_opname));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toPdf(array $data): Response
    {
        return Pdf::loadView('pdf.document', ['data' => $data])
            ->setPaper('a4', 'landscape')
            ->download($data['file'].'.pdf');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function toXlsx(array $data): BinaryFileResponse
    {
        $headings = array_map(
            fn (array $column): string => (string) $column['label'],
            $data['columns'],
        );

        return Excel::download(
            new ArraySheetExport($data['rows'], $headings, $data['title']),
            $data['file'].'.xlsx',
        );
    }
}
