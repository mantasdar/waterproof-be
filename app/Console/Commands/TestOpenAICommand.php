<?php

namespace App\Console\Commands;

use App\Services\OpenAIService;
use App\Services\AIProductExtractor;
use Illuminate\Console\Command;

class TestOpenAICommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'openai:test {--type=chat : Test type (chat, analyze, extract)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test OpenAI service integration';

    /**
     * Execute the console command.
     */
    public function handle(OpenAIService $openai, AIProductExtractor $extractor)
    {
        $type = $this->option('type');

        $this->info("Testing OpenAI Service...");
        $this->info("Model: " . $openai->getModel());
        $this->newLine();

        switch ($type) {
            case 'chat':
                $this->testChat($openai);
                break;
            case 'analyze':
                $this->testAnalyze($extractor);
                break;
            case 'extract':
                $this->testExtract($extractor);
                break;
            default:
                $this->testChat($openai);
                break;
        }

        return Command::SUCCESS;
    }

    protected function testChat(OpenAIService $openai)
    {
        $this->info("Testing basic chat...");

        $messages = [
            $openai->systemMessage('You are a helpful assistant.'),
            $openai->userMessage('Say hello in 5 words or less.'),
        ];

        $response = $openai->chat($messages);

        if ($response) {
            $this->info("✓ Success!");
            $this->line("Response: " . $response['content']);
            $this->line("Tokens used: " . $response['usage']['total_tokens']);
        } else {
            $this->error("✗ Failed to get response from OpenAI");
        }
    }

    protected function testAnalyze(AIProductExtractor $extractor)
    {
        $this->info("Testing waterproof analysis...");

        $name = "Gore-Tex Pro Waterproof Jacket";
        $description = "Professional waterproof jacket with Gore-Tex Pro membrane. 28000mm waterproof rating, fully sealed seams.";

        $result = $extractor->analyzeWaterproofing($name, $description);

        $this->info("✓ Analysis complete!");
        $this->table(
            ['Field', 'Value'],
            [
                ['Is Waterproof', $result['is_waterproof'] ? 'Yes' : 'No'],
                ['Rating', $result['waterproof_rating'] . '/10'],
                ['Product Type', $result['product_type']],
                ['Evidence', $result['evidence']],
            ]
        );
    }

    protected function testExtract(AIProductExtractor $extractor)
    {
        $this->info("Testing HTML extraction...");

        $html = <<<HTML
<div class="product">
    <h1>Regatta Waterproof Jacket</h1>
    <div class="price">€49.99</div>
    <div class="old-price">€99.99</div>
    <p class="description">Lightweight waterproof jacket with sealed seams. Perfect for hiking and outdoor activities.</p>
    <div class="sizes">S, M, L, XL</div>
    <div class="colors">Black, Navy, Red</div>
    <div class="stock">In Stock</div>
</div>
HTML;

        $result = $extractor->extractProductFromHtml($html, 'https://example.com/product', 'Test Store');

        if ($result) {
            $this->info("✓ Extraction complete!");
            $this->table(
                ['Field', 'Value'],
                [
                    ['Name', $result['name']],
                    ['Price', $result['price'] ?? 'N/A'],
                    ['Original Price', $result['original_price'] ?? 'N/A'],
                    ['In Stock', $result['in_stock'] ? 'Yes' : 'No'],
                ]
            );
        } else {
            $this->error("✗ Failed to extract data");
        }
    }
}
