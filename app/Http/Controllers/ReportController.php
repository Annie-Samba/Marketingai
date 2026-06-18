<?php
// app/Http/Controllers/ReportController.php

namespace App\Http\Controllers;

use App\Models\Report;
use App\Services\ReportGenerationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
  public function __construct(
      protected ReportGenerationService $reportService
  ) {}

  public function index(Request $request)
  {
      $reports = $request->user()
          ->reports()
          ->latest()
          ->paginate(15);

      return response()->json($reports);
  }

  public function generate(Request $request)
  {
      $request->validate([
          'title' => 'nullable|string|max:255',
          'type' => 'required|in:campaign_summary,performance_analysis,custom',
          'platforms' => 'nullable|array',
          'date_from' => 'nullable|date',
          'date_to' => 'nullable|date',
          'campaign_ids' => 'nullable|array',
      ]);

      $filters = $request->only([
          'title', 'type', 'platforms', 'date_from', 
          'date_to', 'campaign_ids', 'status'
      ]);

      $report = $this->reportService->generateCampaignReport(
          $request->user(),
          $filters
      );

      return response()->json([
          'success' => true,
          'report' => $report,
          'message' => 'Report generated successfully',
      ]);
  }

  public function show(Request $request, Report $report)
  {
      $this->authorize('view', $report);

      return response()->json([
          'success' => true,
          'report' => $report,
      ]);
  }

  public function download(Request $request, Report $report)
  {
      $this->authorize('view', $report);

      if (!$report->file_path || !Storage::exists('public/' . $report->file_path)) {
          return response()->json([
              'success' => false,
              'message' => 'Report file not found',
          ], 404);
      }

      return Storage::download('public/' . $report->file_path, $report->title . '.pdf');
  }

  public function destroy(Request $request, Report $report)
  {
      $this->authorize('delete', $report);

      if ($report->file_path) {
          Storage::delete('public/' . $report->file_path);
      }

      $report->delete();

      return response()->json([
          'success' => true,
          'message' => 'Report deleted successfully',
      ]);
  }
}