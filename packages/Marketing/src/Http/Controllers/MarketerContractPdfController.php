<?php

namespace Packages\Marketing\Http\Controllers;

use App\Http\Controllers\Controller;
use Packages\Marketing\Models\MarketerContract;
use Packages\Marketing\Services\MarketerContractService;
use Illuminate\Http\Request;

class MarketerContractPdfController extends Controller
{
    public function __invoke(Request $request, MarketerContract $contract, MarketerContractService $contracts)
    {
        $user = $request->user();
        abort_unless($user, 403);

        $owns = (int) $contract->marketer_user_id === (int) $user->id;
        $isAdmin = $user->isAdmin();
        abort_unless($owns || $isAdmin, 403);

        return $contracts->pdfResponse($contract, (bool) $request->boolean('inline'));
    }
}
