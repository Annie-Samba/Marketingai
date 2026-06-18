<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
  public function run(): void
  {
      // Create test users based on your questionnaire roles
      $roles = [
          'Marketing Manager',
          'Digital Ad Specialist',
          'Data Analyst',
          'Creative Director',
          'Media Planner',
          'Account Executive',
      ];

      $agencies = [
          'Digital Savannah Agency',
          'Nairobi Marketing Hub',
          'East Africa Ads',
          'Kenyan Creative Studio',
          'Metro Digital Solutions',
      ];

      foreach ($roles as $role) {
          User::create([
              'name' => fake()->name(),
              'email' => strtolower(str_replace(' ', '.', $role)) . '@test.com',
              'phone' => '+254' . rand(700000000, 799999999),
              'role' => $role,
              'agency_name' => fake()->randomElement($agencies),
              'experience_years' => rand(1, 15),
              'password' => Hash::make('password'),
              'email_verified_at' => now(),
          ]);
      }

      // Create demo user if doesn't exist
      User::firstOrCreate(
          ['email' => 'demo@marketingai.co.ke'],
          [
              'name' => 'Demo User',
              'phone' => '+254712345678',
              'role' => 'Marketing Manager',
              'agency_name' => 'Demo Agency',
              'experience_years' => 5,
              'password' => Hash::make('demo123'),
              'email_verified_at' => now(),
          ]
      );
  }
}