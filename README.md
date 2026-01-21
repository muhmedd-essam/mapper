# Intelligent Area Matching Pipeline

A Laravel-based proof-of-concept for intelligent address-to-area mapping using a multi-layer processing pipeline.

## Architecture

```
┌─────────────────┐
│  POST Request   │
│  /api/resolve-area
└────────┬────────┘
         │
   ┌─────▼─────┐
   │  Layer 1  │  Sanitization
   │  Clean    │  - Remove noise (شقة، الدور، رقم)
   │  Address  │  - Normalize Arabic chars
   └─────┬─────┘
         │
   ┌─────▼─────┐
   │  Layer 2  │  Geolocation
   │  OSM      │  - Nominatim API lookup
   │  Lookup   │  - 1.5s timeout
   └─────┬─────┘  - Cached results
         │
   ┌─────▼─────┐
   │  Layer 3  │  AI Reasoning
   │  AI       │  - Groq LLM API
   │  Mapping  │  - Rank possible matches
   └─────┬─────┘
         │
   ┌─────▼─────┐
   │  Layer 4  │  Validation
   │  Safety   │  - Verify area exists
   │  Check    │  - Confidence threshold
   └─────┬─────┘
         │
   ┌─────▼─────┐
   │  Response │  matched | unmapped
   └───────────┘
```

## Installation

```bash
# Install dependencies
composer install

# Copy environment file
cp .env.example .env

# Set your Groq API key in .env
GROQ_API_KEY=your_api_key_here

# Generate app key
php artisan key:generate

# Start server
php artisan serve
```

## API Endpoints

### Resolve Single Address

```
POST /api/resolve-area
```

**Request:**
```json
{
  "address": "شقة 5 الدور التالت شارع طومان باي بجوار كشك، القاهرة",
  "areas": [
    { "name": "Heliopolis" },
    { "name": "Nasr City" },
    { "name": "Abbaseya" }
  ]
}
```

**Response (matched):**
```json
{
  "status": "matched",
  "area": "Heliopolis",
  "confidence": 0.85,
  "explanation": "OSM located address in Heliopolis, Cairo. AI reasoning: Exact match found.",
  "debug": {
    "execution_time_ms": 1250,
    "sanitized": {
      "clean_address": "شارع طومان باي، القاهره",
      "removed_tokens": ["شقة 5", "الدور التالت", "بجوار كشك"]
    },
    "osm": {
      "district": "Heliopolis",
      "city": "Cairo",
      "confidence": "street"
    },
    "ai_matches": [
      { "area": "Heliopolis", "reason": "Exact district match" }
    ]
  }
}
```

**Response (unmapped):**
```json
{
  "status": "unmapped",
  "reason": "No safe mapping found between OSM location and client areas",
  "osm_district": "Zaitoun",
  "osm_city": "Cairo"
}
```

### Resolve Batch Addresses

```
POST /api/resolve-area/batch
```

**Request:**
```json
{
  "addresses": [
    "شارع التحرير، المهندسين",
    "9 el khalil, lebanon square, Giza"
  ],
  "areas": [
    { "name": "Mohandessin" },
    { "name": "Dokki" },
    { "name": "Giza" }
  ]
}
```

## Pipeline Layers

### Layer 1: Sanitization
- Removes noise: شقة، الدور، رقم، أمام، خلف، بجوار
- Normalizes Arabic: أ/إ/آ → ا, ى → ي, ة → ه
- Lowercases English text
- Preserves removed tokens as metadata

### Layer 2: Geolocation (OSM)
- Queries OpenStreetMap Nominatim API
- 1.5 second timeout (non-blocking)
- Results cached for 24 hours
- Returns district, city, and confidence level

### Layer 3: AI Reasoning
- Uses Groq LLM (llama-3.3-70b-versatile)
- Maps OSM location to client areas
- Returns ranked matches with reasons
- Only suggests from provided areas list

### Layer 4: Validation
- Verifies matched area exists in client list
- Applies confidence threshold (0.60 minimum)
- Returns "unmapped" for unsafe matches
- Zero hallucination policy

## Environment Variables

```
GROQ_API_KEY=your_groq_api_key
GROQ_MODEL=llama-3.3-70b-versatile
```

## File Structure

```
app/
├── Http/Controllers/
│   └── AreaResolverController.php    # Pipeline orchestration
├── Services/Pipeline/
│   ├── SanitizationService.php       # Layer 1
│   ├── GeolocationService.php        # Layer 2
│   ├── AiReasoningService.php        # Layer 3
│   └── ValidationService.php         # Layer 4
routes/
└── api.php                           # API routes
```

## License

MIT
