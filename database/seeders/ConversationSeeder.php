<?php

namespace Database\Seeders;

use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ConversationSeeder extends Seeder
{
  public function run(): void
  {
      $users = User::all();

      foreach ($users as $user) {
          // Create 3-5 conversations per user
          $conversationCount = rand(3, 5);
          
          for ($i = 0; $i < $conversationCount; $i++) {
              $conversation = Conversation::create([
                  'user_id' => $user->id,
                  'title' => $this->generateConversationTitle(),
                  'session_id' => \Illuminate\Support\Str::uuid(),
                  'context' => [],
                  'last_activity_at' => now()->subHours(rand(1, 72)),
                  'created_at' => now()->subDays(rand(1, 30)),
              ]);

              // Add some messages to the conversation
              $this->addSampleMessages($conversation);
          }
      }
  }

  protected function generateConversationTitle(): string
  {
      $titles = [
          'Campaign Performance Review',
          'Budget Optimization Query',
          'Conversion Rate Analysis',
          'ROI Improvement Discussion',
          'Platform Comparison',
          'Q1 Marketing Report',
          'Ad Creative Performance',
          'Audience Targeting Help',
      ];

      return fake()->randomElement($titles);
  }

  protected function addSampleMessages(Conversation $conversation): void
  {
      $messageExchanges = [
          [
              'user' => 'Show me my best performing campaign',
              'assistant' => "Based on the performance data, **'Summer Fashion Sale - Lead Generation'** is currently your top-performing campaign on Meta. It shows strong ROI at 245% and conversion metrics with 67 conversions at KES 1,335 CPA. Would you like a detailed breakdown?",
          ],
          [
              'user' => 'How can I improve my conversion rates?',
              'assistant' => "I've analyzed your campaigns and here are some recommendations:\n\n1. **Increase budget** for high-performing campaigns to maximize ROI\n2. **Review targeting** for campaigns with low CTR (<1%)\n3. **A/B test** ad creatives to improve conversion rates\n\nWould you like specific recommendations for any particular campaign?",
          ],
          [
              'user' => 'Generate a report for last month',
              'assistant' => "I've generated your monthly performance report. It includes:\n- Total spend: KES 245,000\n- Total conversions: 156\n- Average ROI: 189%\n- Top platform: Meta (45% of conversions)\n\nThe report is ready for download. Would you like me to highlight any specific insights?",
          ],
      ];

      $exchange = fake()->randomElement($messageExchanges);

      // User message
      $conversation->addMessage(
          'user',
          $exchange['user'],
          ['intent' => 'query'],
          []
      );

      // Assistant response
      $conversation->addMessage(
          'assistant',
          $exchange['assistant'],
          ['intent' => 'response', 'confidence' => 0.95],
          [
              ['type' => 'campaign', 'id' => rand(1, 100), 'platform' => 'meta']
          ]
      );
  }
}
