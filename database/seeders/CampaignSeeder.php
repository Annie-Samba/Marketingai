<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class CampaignSeeder extends Seeder
{
  public function run(): void
  {
      $faker = Faker::create();
      $users = User::all();

      $platforms = ['google_ads', 'meta', 'tiktok', 'instagram'];
      
      $campaignTypes = [
          'Brand Awareness',
          'Lead Generation',
          'Product Launch',
          'Seasonal Sale',
          'Re-engagement',
          'App Install',
          'Website Traffic',
          'Conversion',
      ];

      $kenyanProducts = [
          'M-Pesa Services',
          'Safaricom Data Bundles',
          'Real Estate Nairobi',
          'Laptop Deals Kenya',
          'Fashion Store',
          'Online Grocery',
          'Mobile Banking',
          'E-Learning Platform',
          'Food Delivery',
          'Beauty Products',
          'Electronics Store',
          'Travel Kenya',
      ];

      foreach ($users as $user) {
          // Create 15-25 campaigns per user
          $campaignCount = rand(15, 25);
          
          for ($i = 0; $i < $campaignCount; $i++) {
              $platform = $faker->randomElement($platforms);
              $type = $faker->randomElement($campaignTypes);
              $product = $faker->randomElement($kenyanProducts);
              
              $budget = $faker->randomFloat(2, 10000, 500000); // KES 10k - 500k
              $spend = $budget * $faker->randomFloat(2, 0.3, 0.95); // 30-95% utilization
              
              $impressions = rand(5000, 500000);
              $clicks = (int)($impressions * $faker->randomFloat(4, 0.005, 0.05)); // 0.5-5% CTR
              $conversions = (int)($clicks * $faker->randomFloat(4, 0.01, 0.08)); // 1-8% conversion rate
              
              $ctr = $impressions > 0 ? round(($clicks / $impressions) * 100, 2) : 0;
              $cpc = $clicks > 0 ? round($spend / $clicks, 2) : 0;
              $cpa = $conversions > 0 ? round($spend / $conversions, 2) : 0;
              
              $status = $faker->randomElement(['active', 'active', 'active', 'paused', 'completed']);
              
              Campaign::create([
                  'user_id' => $user->id,
                  'external_id' => $platform . '_' . $faker->unique()->numberBetween(100000, 999999),
                  'platform' => $platform,
                  'name' => "{$product} - {$type} " . now()->subDays(rand(1, 90))->format('M Y'),
                  'status' => $status,
                  'budget' => $budget,
                  'spend' => $spend,
                  'impressions' => $impressions,
                  'clicks' => $clicks,
                  'conversions' => $conversions,
                  'ctr' => $ctr,
                  'cpc' => $cpc,
                  'cpa' => $cpa,
                  'raw_data' => [
                      'audience_size' => rand(50000, 2000000),
                      'frequency' => $faker->randomFloat(2, 1.5, 4.5),
                      'reach' => (int)($impressions * 0.7),
                  ],
                  'platform_created_at' => now()->subDays(rand(1, 180)),
                  'last_synced_at' => now()->subHours(rand(1, 24)),
                  'created_at' => now()->subDays(rand(1, 180)),
              ]);
          }
      }
  }
}