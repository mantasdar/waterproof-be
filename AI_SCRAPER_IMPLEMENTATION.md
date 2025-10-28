# AI-Powered Scraper Implementation

## Overview
Enhanced the product scraper with intelligent AI-based scraping capabilities using OpenAI GPT-4o-mini. The scraper can now autonomously discover and extract waterproof products from e-commerce sites without predefined scraper configurations.

## Key Enhancements

### 1. Intelligent URL Discovery
The scraper now uses OpenAI to analyze store homepages and discover relevant product listing URLs:
- Analyzes HTML structure to identify category pages
- Prioritizes waterproof and outdoor gear sections
- Returns up to 5 relevant URLs with reasoning
- Fallback to direct extraction if no URLs found

**Method**: `ProductScraperService::discoverProductUrls()`

### 2. Unified Product Extraction
All product extraction paths now include waterproof analysis:
- Product list scraping
- Search results scraping
- AI-based scraping
- Individual product page scraping

**Method**: `ProductScraperService::extractAndAnalyzeProduct()`

### 3. Enhanced scrapeWithAI() Method
When no scraper configuration exists, the system:
1. Fetches the store homepage
2. Uses AI to discover product listing URLs
3. Scrapes discovered URLs (up to 3)
4. Extracts and analyzes products from each URL
5. Returns consolidated product data

### 4. HTML Cleaning for AI
Optimized HTML processing to reduce token usage:
- Removes scripts and styles
- Strips HTML comments
- Compresses whitespace
- Truncates to 15,000 characters

**Method**: `ProductScraperService::cleanHtmlForAI()`

## Architecture

```
ProductScraperService
├── OpenAIService (injected)
├── AIProductExtractor (injected)
│   └── OpenAIService (injected)
└── Methods:
    ├── scrapeWithAI() → Intelligent AI-based scraping
    ├── discoverProductUrls() → AI URL discovery
    ├── extractAndAnalyzeProduct() → Extract + waterproof analysis
    ├── extractProductsFromHtml() → Multi-product extraction
    └── scrapeProductPage() → Single product scraping
```

## Configuration

### OpenAI Settings (config/scraper.php)
```php
'ai_model' => env('SCRAPER_AI_MODEL', 'gpt-4o-mini'),
'ai_temperature' => env('SCRAPER_AI_TEMPERATURE', 0.1),
'ai_max_tokens' => env('SCRAPER_AI_MAX_TOKENS', 2000),
```

### Environment Variables
```env
OPENAI_API_KEY=your-api-key-here
SCRAPER_AI_MODEL=gpt-4o-mini
SCRAPER_AI_TEMPERATURE=0.1
SCRAPER_AI_MAX_TOKENS=2000
```

## Testing

### Test OpenAI Integration
```bash
# Basic chat test
php artisan openai:test --type=chat

# Waterproof analysis test
php artisan openai:test --type=analyze

# Product extraction test
php artisan openai:test --type=extract
```

### Test Store Scraping
```bash
# Show available stores
php artisan scraper:test

# Test specific store with existing config
php artisan scraper:test sportland_lt

# Force AI-based scraping (ignore config)
php artisan scraper:test sportland_lt --ai

# Limit displayed products
php artisan scraper:test sportland_lt --ai --limit=3
```

## Features

### Automatic Fallbacks
1. **URL Discovery Fails** → Direct homepage extraction
2. **AI Extraction Fails** → Keyword-based waterproof detection
3. **Product Nodes Not Found** → Full page AI extraction

### Rate Limiting
- 1 second delay between product pages
- 2 seconds delay between search keywords
- 2 seconds delay between discovered URLs

### Data Quality
All products include:
- ✅ Name, description, price
- ✅ Waterproof analysis (is_waterproof, rating, evidence)
- ✅ Product type classification
- ✅ Stock availability
- ✅ Image URLs and category data
- ✅ Scraped timestamp and metadata

## Benefits

### 1. Zero Configuration Required
Add new stores without defining scraper configs - AI figures it out

### 2. Adaptive to Site Changes
AI-based extraction adapts to HTML structure changes automatically

### 3. Intelligent Waterproof Detection
Analyzes product descriptions for technical specs:
- Waterproof ratings (mm)
- Material technologies (Gore-Tex, sealed seams)
- Product type classification

### 4. Consistent Data Quality
All extraction paths use the same waterproof analysis logic

## Future Improvements

### Potential Enhancements
- [ ] Cache discovered URLs per store to reduce API calls
- [ ] Implement retry logic for failed API requests
- [ ] Add confidence scores to waterproof analysis
- [ ] Support for pagination in AI URL discovery
- [ ] Batch processing for multiple products in single AI call
- [ ] Category and gender auto-classification using AI
- [ ] Multi-language support for product descriptions

### Performance Optimization
- [ ] Implement Redis caching for OpenAI responses
- [ ] Queue-based async scraping for large stores
- [ ] Rate limit optimization based on store responsiveness
- [ ] Token usage tracking and optimization

## Files Modified

### New Files
- `app/Services/OpenAIService.php` - OpenAI API wrapper service
- `app/Console/Commands/TestOpenAICommand.php` - OpenAI testing command
- `app/Console/Commands/TestScraperCommand.php` - Scraper testing command

### Enhanced Files
- `app/Services/ProductScraperService.php`
  - Added OpenAI service injection
  - Enhanced `scrapeWithAI()` method with URL discovery
  - Added `discoverProductUrls()` method
  - Added `extractAndAnalyzeProduct()` method
  - Added `cleanHtmlForAI()` method
  - Refactored `scrapeProductPage()` to use unified extraction
  - Updated `extractProductsFromHtml()` to include waterproof analysis

- `app/Services/AIProductExtractor.php`
  - Refactored to use OpenAI service instead of facade
  - Constructor now injects OpenAIService

- `config/scraper.php`
  - Added AI model configuration
  - Added temperature and max tokens settings
  - Added 4 new stores (aboutyou.lt, zalando.lt, hiatus.lt, eavalyne.lt)

## Notes

### API Costs
- GPT-4o-mini is highly cost-effective (~$0.15 per 1M input tokens)
- Average scrape: 3-5 AI calls per store
- Estimated cost: $0.001-0.003 per store scrape

### Rate Limits
- OpenAI has rate limits per tier
- Current implementation respects these limits
- Monitor usage at https://platform.openai.com/usage

### Best Practices
1. Always test new stores with `--ai` flag first
2. Monitor logs for AI extraction quality
3. Create scraper configs for frequently scraped stores
4. Use AI mode as fallback or for rarely scraped stores

---

**Last Updated**: 2025-10-28
**Author**: Waterproof API Team
