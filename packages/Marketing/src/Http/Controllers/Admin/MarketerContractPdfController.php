<?php

namespace Packages\Marketing\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Services\MarketerContractService;
use Illuminate\Http\Request;

class MarketerContractPdfController extends Controller
{
    public function __invoke(Request $request, MarketerContract $contract, MarketerContractService $contracts)
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return $contracts->pdfResponse($contract, (bool) $request->boolean('inline'));
    }
}
