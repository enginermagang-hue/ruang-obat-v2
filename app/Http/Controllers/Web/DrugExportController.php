<?php

namespace App\Http\Controllers\Web;

use App\Exports\DrugTemplateExport;
use App\Http\Controllers\Controller;
use App\Models\Drug;
use App\Services\Export\ArraySheetExport;
use App\Services\Export\DrugExportData;
use App\Support\AuditLogger;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Ekspor daftar obat dan unduhan template impor.
 * Unduhan lewat web route agar langsung diproses browser.
 */
class DrugExportController extends Controller
{
    use AuthorizesRequests;

    public function export(Request $request): BinaryFileResponse
    {
        $this->authorize('viewAny', Drug::class);

        $data = (new DrugExportData)->build($request);
        $filename = 'obat-'.now()->format('Ymd-Hi');

        AuditLogger::writeBatch('MASTER', 'drug.exported', null, [
            'filters' => $data['filters'],
            'rows' => $data['total'],
        ], $filename);

        return Excel::download(
            new ArraySheetExport($data['rows'], $data['headings'], __('master.drugs.table.title')),
            $filename.'.xlsx',
        );
    }

    public function template(): BinaryFileResponse
    {
        $this->authorize('create', Drug::class);

        $filename = 'template-import-obat';

        AuditLogger::writeBatch('MASTER', 'drug.template_downloaded', null, null, $filename);

        return Excel::download(new DrugTemplateExport, $filename.'.xlsx');
    }
}
