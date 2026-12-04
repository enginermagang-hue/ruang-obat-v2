<?php

namespace App\Http\Controllers\Web;

use App\Exports\SupplierSheetExport;
use App\Exports\SupplierTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Services\Export\SupplierExportData;
use App\Support\AuditLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor daftar supplier dan unduhan template impor.
 * Unduhan lewat web route agar langsung diproses browser.
 */
class SupplierExportController extends Controller
{
    use AuthorizesRequests;

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', Supplier::class);

        $data = (new SupplierExportData)->build($request);
        $filename = 'supplier-'.now()->format('Ymd-Hi');

        AuditLogger::writeBatch('MASTER', 'supplier.exported', null, [
            'filters' => $data['filters'],
            'rows' => $data['total'],
        ], $filename);

        return Excel::download(
            new SupplierSheetExport($data['rows'], $data['headings'], __('master.suppliers.table.title'), ['B', 'C']),
            $filename.'.xlsx',
        );
    }

    public function template(): BinaryFileResponse
    {
        $this->authorize('create', Supplier::class);

        $filename = 'template-import-supplier';

        AuditLogger::writeBatch('MASTER', 'supplier.template_downloaded', null, null, $filename);

        return Excel::download(new SupplierTemplateExport, $filename.'.xlsx');
    }
}
