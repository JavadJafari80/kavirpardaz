<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quote;
use App\Services\SoftwareDocuments\SoftwareDocumentRenderer;
use Illuminate\Http\Request;

class QuotePdfController extends Controller
{
    public function __invoke(Quote $quote, Request $request, SoftwareDocumentRenderer $renderer)
    {
        $quote->load(['items.product', 'customer', 'creator', 'authorizer']);

        $inline = $request->boolean('inline');

        return $renderer->downloadPdf($quote, $inline);
    }
}
