<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class RecommendationSeeder extends Seeder
{
  public function run(): void
  {
      $users = User::all();

      foreach ($users as $user) {
          $campaigns = $user->campaigns()->where('status', 'active')->get();

          if ($campaigns->isEmpty()) {
              continue;
          }

          // Generate 5-10 recommendations per user
          $recommendationCount = rand(5, 10);
          
          for ($i = 0; $i < $recommendationCount; $i++) {
              $campaign = $campaigns->random();
              $recommendationType = $this->getRecommendationType();
              
              Recommendation::create([
                  'user_id' => $user->id,
                  'campaign_id' => $campaign->id,
                  'type' => $recommendationType['type'],
                  'title' => $recommendationType['title'],
                  'description' => $this->generateDescription($campaign, $recommendationType),
                  'actions' => $recommendationType['actions'],
                  'confidence_score' => round(rand(70, 95) / 100, 2),
                  'supporting_data' => [
                      'current_ctr' => $campaign->ctr,
                      'current_cpa' => $campaign->cpa,
                      'current_roi' => $campaign->roi,
                      'benchmark_ctr' => 2.5,
                      'benchmark_cpa' => 3000,
                  ],
                  'status' => fake()->randomElement(['pending', 'pending', 'pending', 'accepted', 'rejected']),
                  'created_at' => now()->subDays(rand(1, 14)),
              ]);
          }
      }
  }

  protected function getRecommendationType(): array
  {
      $types = [
          [
              'type' => 'budget_optimization',
              'title' => 'Increase budget for high-performing campaign',
              'actions' => [
                  'Increase daily budget by 20-30%',
                  'Monitor performance for 7 days',
                  'Adjust based on CPA trends',
              ],
          ],
          [
              'type' => 'audience_targeting',
              'title' => 'Refine audience targeting',
              'actions' => [
                  'Review current audience demographics',
                  'Exclude low-performing segments',
                  'Test lookalike audiences',
              ],
          ],
          [
              'type' => 'content_improvement',
              'title' => 'Improve ad creative performance',
              'actions' => [
                  'A/B test new ad copy variations',
                  'Update visual creative',
                  'Add strong call-to-action',
              ],
          ],
          [
              'type' => 'conversion_optimization',
              'title' => 'Optimize conversion funnel',
              'actions' => [
                  'Review landing page performance',
                  'Simplify conversion process',
                  'Add trust signals and testimonials',
              ],
          ],
          [
              'type' => 'bidding_strategy',
              'title' => 'Adjust bidding strategy',
              'actions' => [
                  'Switch to conversion-based bidding',
                  'Set target CPA goals',
                  'Monitor for 3-5 days before further adjustments',
              ],
          ],
      ];

      return fake()->randomElement($types);
  }

  protected function generateDescription(Campaign $campaign, array $recommendationType): string
  {
      $descriptions = [
          'budget_optimization' => "Campaign '{$campaign->name}' is performing well with a {$campaign->roi}% ROI. Increasing the budget could scale conversions while maintaining efficiency.",
          'audience_targeting' => "The current CTR of {$campaign->ctr}% suggests room for audience refinement. Optimizing targeting could improve engagement and lower CPA.",
          'content_improvement' => "Ad creative appears to be underperforming relative to benchmarks. Testing new variations could improve CTR from {$campaign->ctr}% to 3%+.",
          'conversion_optimization' => "With {$campaign->clicks} clicks but only {$campaign->conversions} conversions, there's a conversion rate issue. The landing page may need optimization.",
          'bidding_strategy' => "Current CPA of KES {$campaign->cpa} is above the ideal target. Adjusting bidding strategy could improve cost efficiency.",
      ];

      return $descriptions[$recommendationType['type']] ?? 'Optimization recommended based on performance data.';
  }
}