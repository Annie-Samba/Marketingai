# Marketing AI Assistant - Application Architecture

## Authentication Flow (Session-Based)

### Flow A: User Journey

```
1. Visit root (/) → Login.vue
2. Enter credentials → POST /login → AuthController@login
3. Success → Session created → Redirect to /dashboard
4. Dashboard loads with Inertia props (server-side data)
```

**Key Points:**

- ✅ Using Laravel session authentication (NOT tokens)
- ✅ Inertia.js for SPA experience with server-side routing
- ✅ User data shared via Inertia middleware

---

## Chat Flow (Main AI Feature)

### Flow B: Chat Interaction

```
User Input → ChatController → Intent Detection → Handler Selection → Response

┌──────────────┐
│  User Types  │
│   Message    │
└──────┬───────┘
       │
       ▼
┌─────────────────────┐
│ POST /api/chat/     │
│      message        │
│                     │
│ Body: {             │
│   message: "...",   │
│   conversation_id   │
│ }                   │
└──────┬──────────────┘
       │
       ▼
┌─────────────────────────────────────┐
│ ChatController@sendMessage()        │
│                                     │
│ 1. Validate input                   │
│ 2. Get/create conversation          │
│ 3. Save user message                │
│ 4. Detect intent                    │
└──────┬──────────────────────────────┘
       │
       ▼
┌─────────────────────────────────────┐
│ IntentService@detectIntent()        │
│                                     │
│ Returns: {                          │
│   intent: "show_best_campaign",     │
│   entities: {...},                  │
│   confidence: 0.95                  │
│ }                                   │
└──────┬──────────────────────────────┘
       │
       ├─────────────────┬─────────────────┬───────────────┐
       │                 │                 │               │
       ▼                 ▼                 ▼               ▼
┌─────────────┐ ┌─────────────┐ ┌──────────────┐ ┌──────────────┐
│ Direct      │ │ Direct      │ │ RAG +        │ │ General      │
│ Handler     │ │ Handler     │ │ LLM          │ │ Query        │
│             │ │             │ │              │ │              │
│ Best        │ │ Improve     │ │ Complex      │ │ Fallback     │
│ Campaign    │ │ Conversions │ │ Questions    │ │ Response     │
└─────────────┘ └─────────────┘ └──────────────┘ └──────────────┘
       │                 │                 │               │
       └─────────────────┴─────────────────┴───────────────┘
                         │
                         ▼
              ┌──────────────────────┐
              │ Save assistant       │
              │ message to DB        │
              │                      │
              │ Track:               │
              │ - Response time      │
              │ - Sources            │
              │ - Metadata           │
              └──────┬───────────────┘
                     │
                     ▼
              ┌──────────────────────┐
              │ Return JSON          │
              │ {                    │
              │   success: true,     │
              │   message: "...",    │
              │   sources: [...],    │
              │   metadata: {...}    │
              │ }                    │
              └──────────────────────┘
```

---

## Intent Handlers

### 1. Direct Intent Handlers (Fast Response - No LLM)

#### TC01: Show Best Campaign

- **Intent**: `show_best_campaign`
- **Handler**: `RecommendationEngine@getBestCampaign()`
- **Logic**: Query campaigns, calculate ROI, return top performer
- **Response Time**: < 1s

#### TC02: Improve Conversions

- **Intent**: `improve_conversions`
- **Handler**: `RecommendationEngine@generateConversionRecommendations()`
- **Logic**: Analyze low-performing campaigns, generate actionable tips
- **Response Time**: < 1.5s

### 2. RAG + LLM (Complex Queries)

For queries that need context:

1. **RAGService** retrieves relevant campaign data
2. **LLMService** generates natural response with context
3. **Fallback**: If LLM unavailable, use template responses

---

## Services Architecture

### IntentService

- Detects user intent from message
- Extracts entities (dates, platforms, metrics)
- Returns intent classification

### RecommendationEngine

- Direct handlers for common queries
- Campaign analysis and optimization
- Performance insights

### RAGService

- Retrieval-Augmented Generation
- Searches relevant campaign data
- Returns formatted context for LLM

### LLMService

- Interfaces with AI model (OpenAI/local)
- Generates natural language responses
- Includes fallback mock responses

---

## API Endpoints

### Authentication (Web Routes)

```
POST   /login              → Login
POST   /register           → Register
POST   /logout             → Logout
GET    /dashboard          → Dashboard (Inertia)
```

### Chat API

```
POST   /api/chat/message                    → Send message
GET    /api/chat/conversations              → List conversations
GET    /api/chat/conversations/{id}         → Get conversation
DELETE /api/chat/conversations/{id}         → Delete conversation
```

### Campaigns API

```
GET    /api/campaigns                       → List campaigns
GET    /api/campaigns/{id}                  → Get campaign
POST   /api/campaigns/upload                → Upload CSV
```

### Recommendations API

```
GET    /api/recommendations                 → List recommendations
POST   /api/recommendations/{id}/accept     → Accept recommendation
POST   /api/recommendations/{id}/reject     → Reject recommendation
```

### Dashboard API

```
GET    /api/dashboard/stats                 → Get dashboard stats
```

---

## Database Schema

### Key Tables

- **users** - User accounts
- **conversations** - Chat conversations
- **messages** - Chat messages (user + assistant)
- **campaigns** - Campaign data (Google Ads, Meta, etc.)
- **recommendations** - AI-generated recommendations
- **data_sources** - Connected platforms
- **reports** - Generated reports

---

## Performance Requirements

- **NFR-01**: Response time < 3 seconds
- **NFR-02**: 95% uptime
- **NFR-03**: Handle 100 concurrent users
- **NFR-04**: Data retention: 1 year

---

## Testing Scenarios

### TC01: Best Campaign Query

- Input: "Show my best performing campaign"
- Expected: Direct response with top campaign by ROI
- Time: < 1s

### TC02: Conversion Improvement

- Input: "How can I improve conversions?"
- Expected: Analysis + 3-5 actionable recommendations
- Time: < 1.5s

### TC03: Empty Input

- Input: ""
- Expected: Helpful error message with suggestions
- Time: < 0.1s

### TC04: Complex Query

- Input: "Compare Meta vs Google Ads performance last month"
- Expected: RAG + LLM response with data comparison
- Time: < 3s

---

## Frontend Architecture

### Pages

- **Login.vue** - Authentication
- **Dashboard.vue** - Overview stats
- **Chat.vue** - Main chat interface
- **Campaign.vue** - Campaign list
- **CampaignDetail.vue** - Campaign details
- **Recommendations.vue** - AI recommendations
- **Reports.vue** - Report generation

### State Management

- **Pinia stores** for global state
- **Inertia props** for server data
- **Real-time updates** via polling/websockets (future)

---

## Environment Variables

```env
# App
APP_NAME="Marketing AI Assistant"
APP_URL=http://marketing-ai-assistant.test

# Database
DB_CONNECTION=mysql
DB_DATABASE=marketingaiassistant

# LLM Configuration
LLM_PROVIDER=openai
OPENAI_API_KEY=your_key_here
LLM_MODEL=gpt-4

# Features
ENABLE_REAL_LLM=false  # Set to true when you have API key
```

---

## Production Checklist

- [ ] Set up proper error handling
- [ ] Add request validation
- [ ] Implement rate limiting
- [ ] Add logging and monitoring
- [ ] Set up caching for frequent queries
- [ ] Optimize database queries
- [ ] Add loading states in UI
- [] Implement proper error messages
- [ ] Add unit and integration tests
- [ ] Security audit
- [ ] Performance testing
- [ ] Documentation
