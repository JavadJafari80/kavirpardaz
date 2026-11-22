<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SoftwareDocumentTemplate;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use App\Support\SoftwareDocuments\SoftwareDocumentType;
use Illuminate\Http\Request;

class SoftwareDocumentPreviewController extends Controller
{
    public function __invoke(Request $request, SoftwareDocumentRenderer $renderer)
    {
        $type = (string) $request->query('type', SoftwareDocumentType::PROFORMA);
        if (! SoftwareDocumentType::isValid($type)) {
            abort(404);
        }

        SoftwareDocumentTemplate::ensureDefaults();
        $template = SoftwareDocumentTemplate::forType($type);

        return $renderer->previewPdf($type, $template->settingsMerged());
    }
}
