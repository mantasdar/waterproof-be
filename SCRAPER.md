# Waterproof Products AI Scraper

AI-powered web scraper for collecting waterproof clothing and shoes data from Lithuanian and Baltic e-commerce stores.

## Features

- **AI-Powered Extraction**: Uses OpenAI GPT models to intelligently extract product data from any HTML structure
- **Smart Waterproof Detection**: AI analyzes product descriptions to determine if items are truly waterproof
- **Multi-Store Support**: Scrapes from multiple Lithuanian stores (Sportland, Decathlon, Varle, Pigu, 220.lv)
- **Automated Scheduling**: Daily scraping with configurable times
- **Queue-Based Processing**: Background jobs for efficient scraping
- **JSON/CSV Export**: Automatic export of scraped data
- **REST API**: Query scraped products via API endpoints
- **Product Categorization**: Automatically categorizes items (jackets, pants, shoes, etc.)
- **Waterproof Rating**: 0-10 rating system based on technical specifications

## Setup

### 1. Configure Environment

```bash
# Copy environment file
cp .env.example .env
```

Add your OpenAI API key to `.env`:
```env
OPENAI_API_KEY=sk-your-api-key-here
```

### 2. Run Migrations

```bash
php artisan migrate
```

### 3. Seed Stores

Populate the database with configured Lithuanian stores:

```bash
php artisan db:seed StoreSeeder
```

This will add:
- Sportland.lt
- Decathlon.lt
- Varle.lt
- Pigu.lt
- 220.lv

## Usage

### Manual Scraping

**Scrape all stores:**
```bash
php artisan products:scrape --all
```

**Scrape specific store:**
```bash
php artisan products:scrape --store=sportland_lt
```

**Interactive selection:**
```bash
php artisan products:scrape
```

**Run synchronously (wait for completion):**
```bash
php artisan products:scrape --all --sync
```

### Export Products

**Export to JSON:**
```bash
php artisan products:export
```

**Export waterproof products only:**
```bash
php artisan products:export --waterproof-only
```

**Export to CSV:**
```bash
php artisan products:export --format=csv
```

**Filter by product type:**
```bash
php artisan products:export --type=jacket --waterproof-only --in-stock-only
```

### Automated Scheduling

The scraper runs automatically every day. Configure times in `.env`:

```env
SCRAPER_SCHEDULE_TIME=03:00  # When to scrape
SCRAPER_EXPORT_TIME=05:00    # When to export JSON
```

**Start the scheduler:**
```bash
php artisan schedule:work
```

**Or use cron (production):**
```cron
* * * * * cd /path-to-project && php artisan schedule:run >> /dev/null 2>&1
```

### Queue Workers

Scraping jobs run in the background queue:

```bash
# Start queue worker
php artisan queue:work

# For production with supervisor (already configured in Docker)
```

## API Endpoints

### Get All Products

```http
GET /api/v1/products
```

**Query Parameters:**
- `waterproof` - Filter by waterproof status (true/false)
- `in_stock` - Filter by stock status (true/false)
- `type` - Filter by type (jacket, pants, shoes, accessories)
- `store` - Filter by store code
- `search` - Search by name
- `sort_by` - Sort field (price, name, created_at)
- `sort_order` - Sort direction (asc, desc)
- `per_page` - Results per page (max 100)

**Examples:**
```bash
# Get all waterproof jackets
curl "http://localhost:8000/api/v1/products?waterproof=true&type=jacket"

# Search for shoes
curl "http://localhost:8000/api/v1/products?search=boots&type=shoes"

# Get products from specific store
curl "http://localhost:8000/api/v1/products?store=sportland_lt&in_stock=true"
```

### Get Single Product

```http
GET /api/v1/products/{id}
```

### Get Products by Type

```http
GET /api/v1/products/type/{type}
```

Types: `jacket`, `pants`, `shoes`, `accessories`

### Get Featured Waterproof Products

```http
GET /api/v1/featured
```

Returns 10 random high-quality waterproof products (rating >= 7).

## Configuration

### Add New Store

Edit `config/scraper.php`:

```php
'stores' => [
    [
        'name' => 'New Store',
        'code' => 'newstore_lt',
        'url' => 'https://www.newstore.lt',
        'country' => 'LT',
        'is_active' => true,
        'scraper_config' => [
            'type' => 'search_results',
            'search_url' => 'https://www.newstore.lt/search?q={keyword}',
            'keywords' => ['waterproof', 'nepermirkamas'],
            'max_products' => 50,
        ],
    ],
],
```

Then run:
```bash
php artisan db:seed StoreSeeder
```

### Scraper Types

**1. Search Results** (Recommended)
```php
'scraper_config' => [
    'type' => 'search_results',
    'search_url' => 'https://store.com/search?q={keyword}',
    'keywords' => ['waterproof', 'nepermirkamas'],
]
```

**2. Product List**
```php
'scraper_config' => [
    'type' => 'product_list',
    'url' => 'https://store.com/category/waterproof',
    'product_selector' => 'a.product-link',
]
```

**3. API** (if store provides API)
```php
'scraper_config' => [
    'type' => 'api',
    'api_url' => 'https://api.store.com/products',
]
```

## How It Works

### 1. Scraping Process

```
┌─────────────────┐
│ Laravel         │
│ Scheduler       │ ──> Triggers daily at 03:00
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ Queue Jobs      │ ──> One job per store
│ (Redis)         │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ Scraper Service │ ──> Fetches HTML
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ AI Extractor    │ ──> Extracts data with OpenAI
│ (GPT-4o-mini)   │
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ AI Analyzer     │ ──> Verifies waterproofing
└────────┬────────┘
         │
         ▼
┌─────────────────┐
│ Database        │ ──> Saves products
│ + JSON Export   │
└─────────────────┘
```

### 2. AI Product Extraction

The AI analyzes HTML and extracts:
- Product name
- Description
- Price (current and original)
- Image URL
- Available sizes and colors
- Stock status
- Category

### 3. Waterproof Analysis

AI determines waterproofing by analyzing:
- Technical specifications (e.g., "10000mm waterproof")
- Material descriptions (e.g., "Gore-Tex")
- Keywords in multiple languages
- Sealed seam mentions

Returns:
- `is_waterproof`: true/false
- `waterproof_rating`: 0-10 scale
- `product_type`: jacket/pants/shoes/accessories

## Database Schema

### Products Table
- `id` - Primary key
- `store_id` - Foreign key to stores
- `external_id` - Store's product ID
- `name` - Product name
- `description` - Full description
- `price` - Current price
- `original_price` - Original price (if on sale)
- `currency` - EUR, USD, etc.
- `url` - Product URL
- `image_url` - Main product image
- `category` - Store's category
- `product_type` - jacket/pants/shoes/accessories/other
- `is_waterproof` - Boolean
- `waterproof_rating` - Integer (0-10)
- `sizes_available` - JSON array
- `colors_available` - JSON array
- `in_stock` - Boolean
- `scraped_at` - Last scrape timestamp

### Stores Table
- `id` - Primary key
- `name` - Store name
- `code` - Unique store code
- `url` - Store URL
- `country` - LT, LV, EE, etc.
- `is_active` - Boolean
- `scraper_config` - JSON configuration
- `last_scraped_at` - Last scrape timestamp

### Scrape Logs Table
- `id` - Primary key
- `store_id` - Foreign key
- `status` - started/success/failed
- `products_found` - Count
- `products_created` - Count
- `products_updated` - Count
- `error_message` - If failed
- `duration_seconds` - Scrape duration

## Monitoring

### View Logs

```bash
# Application logs
tail -f storage/logs/laravel.log

# Scrape logs in database
php artisan tinker
>>> App\Models\ScrapeLog::latest()->get()
```

### Check Last Scrape

```bash
php artisan tinker
>>> App\Models\Store::with('scrapeLogs')->get()
```

### Statistics

```bash
php artisan tinker
>>> App\Models\Product::where('is_waterproof', true)->count()
>>> App\Models\Product::groupBy('product_type')->count()
```

## Troubleshooting

### AI Extraction Not Working

**Check API key:**
```bash
php artisan tinker
>>> config('services.openai.key')
```

**Test AI directly:**
```bash
php artisan tinker
>>> $ai = app(\App\Services\AIProductExtractor::class);
>>> $ai->analyzeWaterproofing('Gore-Tex Jacket', 'Waterproof 10000mm')
```

### Scraping Fails

**Check logs:**
```bash
tail -f storage/logs/laravel.log
```

**Test HTTP request:**
```bash
curl -A "Mozilla/5.0" https://www.sportland.lt
```

**Check rate limiting:**
Increase delay in `config/scraper.php`:
```php
'request_delay_seconds' => 3,
```

### No Products Found

**Check store configuration:**
```bash
php artisan tinker
>>> App\Models\Store::where('code', 'sportland_lt')->first()->scraper_config
```

**Run in sync mode for debugging:**
```bash
php artisan products:scrape --store=sportland_lt --sync
```

## Performance

### Optimization Tips

1. **Use queue workers** - Don't run synchronously
2. **Adjust AI model** - Use `gpt-4o-mini` for cost, `gpt-4` for accuracy
3. **Limit products** - Set `max_products` in config
4. **Cache results** - Products are cached in database
5. **Rate limiting** - Respect website limits

### Cost Estimation

Using `gpt-4o-mini`:
- ~$0.002 per product extraction
- ~$0.001 per waterproof analysis
- 100 products ≈ $0.30

Using `gpt-4`:
- ~$0.03 per product
- 100 products ≈ $3.00

## Docker Deployment

The scraper is pre-configured in Docker with:
- Automatic queue workers (2 processes)
- Scheduler running schedule:work
- Redis for queue management

**Start scraping:**
```bash
docker-compose exec app php artisan products:scrape --all
```

**View queue workers:**
```bash
docker-compose logs -f app
```

## Examples

### Example: Daily Automated Scraping

```bash
# 1. Setup scheduler (runs automatically in Docker)
php artisan schedule:work

# 2. At 03:00 - Scrapes all stores
# 3. At 05:00 - Exports waterproof products to JSON
```

### Example: Manual Scraping Workflow

```bash
# 1. Scrape all stores
php artisan products:scrape --all

# 2. Wait for queue to process (or use --sync)
php artisan queue:work

# 3. Export results
php artisan products:export --waterproof-only --in-stock-only

# 4. Check output
cat storage/app/public/products.json
```

### Example: API Integration

```javascript
// Fetch waterproof jackets from Lithuanian stores
fetch('/api/v1/products?waterproof=true&type=jacket&in_stock=true')
  .then(res => res.json())
  .then(data => {
    data.data.forEach(product => {
      console.log(`${product.name} - €${product.price.current}`);
      console.log(`Store: ${product.store.name}`);
      console.log(`Waterproof Rating: ${product.waterproof.rating}/10`);
    });
  });
```

## License

This scraper is part of the Waterproof API project. Use responsibly and respect robots.txt of scraped websites.
