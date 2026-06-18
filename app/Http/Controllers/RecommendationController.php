<?php
// app/Http/Controllers/RecommendationController.php

namespace App\Http\Controllers;

use App\Models\Recommendation;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
  public function index(Request $request)
  {
      $query = $request->user()->recommendations();

      if ($request->has('status')) {
          $query->where('status', $request->status);
      }

      if ($request->has('type')) {
          $query->where('type', $request->type);
      }

      $recommendations = $query->with('campaign')
          ->latest()
          ->paginate(15);

      return response()->json($recommendations);
  }

  public function show(Request $request, Recommendation $recommendation)
  {
      $this->authorize('view', $recommendation);

      $recommendation->load('campaign');

      return response()->json([
          'success' => true,
          'recommendation' => $recommendation,
      ]);
  }

  public function accept(Request $request, Recommendation $recommendation)
  {
      $this->authorize('update', $recommendation);

      $recommendation->update([
          'status' => 'accepted',
          'accepted_at' => now(),
      ]);

      return response()->json([
          'success' => true,
          'message' => 'Recommendation accepted',
          'recommendation' => $recommendation,
      ]);
  }

  public function reject(Request $request, Recommendation $recommendation)
  {
      $this->authorize('update', $recommendation);

      $recommendation->update([
          'status' => 'rejected',
      ]);

      return response()->json([
          'success' => true,
          'message' => 'Recommendation rejected',
      ]);
  }

  public function destroy(Request $request, Recommendation $recommendation)
  {
      $this->authorize('delete', $recommendation);

      $recommendation->delete();

      return response()->json([
          'success' => true,
          'message' => 'Recommendation deleted',
      ]);
  }
}