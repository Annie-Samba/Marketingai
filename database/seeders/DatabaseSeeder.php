<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
  /**
   * Seed the application's database.
   */
  public function run(): void
  {
      $this->call([
          UserSeeder::class,
          CampaignSeeder::class,
          ConversationSeeder::class,
          RecommendationSeeder::class,
      ]);

      $this->command->info('✅ Database seeded successfully!');
      $this->command->info('📧 Demo Login: demo@marketingai.co.ke');
      $this->command->info('🔑 Password: demo123');
  }
}