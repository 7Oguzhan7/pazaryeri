<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\BuildAdminDashboardReportAction;
use App\Http\Controllers\Controller;
use App\Jobs\GenerateAdminSalesReportJob;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(BuildAdminDashboardReportAction $buildReport): Response
    {
        return Inertia::render('Admin/Dashboard', $buildReport->handle());
    }

    public function queueReport(Request $request): RedirectResponse
    {
        $statusFilter = $request->string('status')->toString() ?: null;

        GenerateAdminSalesReportJob::dispatch(
            requestedByUserId: (int) $request->user()->id,
            statusFilter: $statusFilter,
        );

        return back()->with('status', 'admin-report-queued');
    }
}
