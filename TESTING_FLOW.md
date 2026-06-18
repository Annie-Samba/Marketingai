# End-to-End User Flow Test Guide

## Prerequisites

```bash
# 1. Ensure database is migrated and seeded
php artisan migrate:fresh --seed

# 2. Start the development server
npm run dev
php artisan serve
# OR if using Herd, just visit: http://marketing-ai-assistant.test
```

## Complete User Journey Test

### FLOW 1: Authentication & Dashboard

1. **Visit**: `http://marketing-ai-assistant.test`
2. **Login** with seeded credentials:
    - Email: `admin@example.com`
    - Password: `password`
3. **Expected**: Redirect to `/dashboard`
4. **Verify Dashboard Shows**:
    - Total Campaigns count
    - Active Campaigns count
    - Total Spend (KES)
    - Total Conversions
    - Average CTR%
    - Average ROI%
    - Recent 5 campaigns in table
    - Navigation bar visible

---

### FLOW 2: Chat with AI Assistant (CORE FEATURE ⭐)

1. **Click**: "Ask AI Assistant" card OR navigate to `/chat`
2. **Type Test Messages**:

    **Test Case TC01**: Best Performing Campaign

    ```
    Show me my best performing campaign
    ```

    **Expected Response**:
    - Campaign name with highest ROI
    - Metrics: spend, conversions, ROI
    - "Based on analysis of your campaigns..."

    **Test Case TC02**: Budget Optimization

    ```
    How can I optimize my budget?
    ```

    **Expected Response**:
    - Budget optimization recommendations
    - Platform performance comparison
    - Specific actionable advice

    **Test Case TC03**: General Query (uses RAG + LLM)

    ```
    What's the average CTR across all my campaigns?
    ```

    **Expected Response**:
    - Calculated average CTR
    - Context from campaign data
    - AI-generated insights

3. **Verify Chat Features**:
    - ✓ Messages appear in real-time
    - ✓ User messages on right (blue)
    - ✓ AI responses on left (gray)
    - ✓ Sources shown when applicable
    - ✓ Response timing displayed
    - ✓ Markdown formatting works
    - ✓ Navigation bar present

---

### FLOW 3: Data Import (CSV Upload)

1. **From Dashboard**, click **"Upload Campaign Data"** button
2. **Modal Opens**:
    - Select platform (e.g., "Google Ads")
    - Click "Download Template"
3. **Download Template**:
    - ✓ CSV file downloads
    - ✓ Headers: campaign_name, campaign_id, status, budget, spend, etc.
4. **Fill Template** with test data:
    ```csv
    campaign_name,campaign_id,status,budget,spend,impressions,clicks,conversions,ctr,cpa,start_date,end_date,quality_score,ad_group
    Test Campaign,camp_test123,active,50000,35000,125000,5200,280,4.16,125,2024-01-01,2024-03-31,7.5,Ad Group 1
    ```
5. **Upload CSV**:
    - Drag & drop OR click to browse
    - Click "Upload"
6. **Expected Result**:
    - ✓ Success message: "Imported X campaigns"
    - ✓ Dashboard refreshes
    - ✓ New campaign appears in list

---

### FLOW 4: View Recommendations

1. **Navigate to**: `/recommendations`
2. **Verify Page Shows**:
    - Filter tabs: All, Pending, Accepted, Rejected
    - Recommendation cards with:
        - Type (Budget Optimization, Audience Targeting, etc.)
        - Campaign name
        - Description
        - Priority badge
        - Impact & confidence scores
3. **Test Actions**:
    - Click **"Accept"** on a recommendation
        - ✓ Status changes to "accepted"
        - ✓ Badge color updates
    - Click **"Reject"** on another
        - ✓ Status changes to "rejected"
    - Click **"Ask AI"** button
        - ✓ Redirects to chat with pre-filled message

---

### FLOW 5: Generate Report

1. **Navigate to**: `/reports`
2. **Click**: "Generate New Report"
3. **Fill Form**:
    - Title: "Q1 2024 Performance Report"
    - Type: "Campaign Summary"
    - Platforms: Select "Google Ads", "Meta"
    - Date Range: 2024-01-01 to 2024-03-31
4. **Click**: "Generate Report"
5. **Expected**:
    - ✓ Loading indicator appears
    - ✓ Report card created with status "generating"
    - ✓ After a moment, status changes to "completed"
6. **Report Card Shows**:
    - Title
    - Type badge
    - Date generated
    - Summary metrics (Total Spend, Conversions, ROI)
7. **Click**: "Download" button
8. **Expected**:
    - ✓ PDF file downloads
    - ✓ PDF contains:
        - Professional header
        - Performance summary metrics
        - Key insights section
        - Campaign details table
        - Footer

---

### FLOW 6: View Campaigns

1. **Navigate to**: `/campaigns`
2. **Verify**:
    - List of all campaigns
    - Filter options
    - Sort options
    - Platform badges
    - Status indicators
3. **Click** on a campaign
4. **Campaign Detail Page**:
    - Full metrics
    - Performance charts
    - Related recommendations
    - Historical data

---

## API Endpoint Manual Tests

### Test with Browser DevTools (Network Tab)

#### 1. Dashboard Stats

```javascript
fetch('/api/dashboard/stats')
    .then((r) => r.json())
    .then(console.log);
// Expected: { total_campaigns, active_campaigns, total_spend, total_conversions, avg_ctr, avg_roi }
```

#### 2. Chat Message

```javascript
fetch('/api/chat/message', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ message: 'Show me my best performing campaign' }),
})
    .then((r) => r.json())
    .then(console.log);
// Expected: { success: true, response, conversation_id, timing }
```

#### 3. List Campaigns

```javascript
fetch('/api/campaigns')
    .then((r) => r.json())
    .then(console.log);
// Expected: { data: [...campaigns], current_page, total }
```

#### 4. Mock Data Sync

```javascript
fetch('/api/campaigns/sync-mock', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ count: 10 }),
})
    .then((r) => r.json())
    .then(console.log);
// Expected: { success: true, message, campaigns: [...] }
```

#### 5. Get Recommendations

```javascript
fetch('/api/recommendations')
    .then((r) => r.json())
    .then(console.log);
// Expected: { data: [...recommendations] }
```

#### 6. Generate Report

```javascript
fetch('/api/reports/generate', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
        title: 'Test Report',
        type: 'campaign_summary',
    }),
})
    .then((r) => r.json())
    .then(console.log);
// Expected: { success: true, report: {...}, message }
```

---

## Success Criteria Checklist

### ✓ Authentication

- [ ] Login works
- [ ] Registration works
- [ ] Logout works
- [ ] Session persists across page refreshes
- [ ] Protected routes redirect to login

### ✓ Dashboard

- [ ] Stats load correctly
- [ ] Recent campaigns display
- [ ] Navigation works
- [ ] Upload modal opens

### ✓ Chat (CORE)

- [ ] Messages send successfully
- [ ] AI responses received
- [ ] Intent detection works (TC01, TC02)
- [ ] RAG retrieval happens
- [ ] Sources displayed
- [ ] Conversation history saved
- [ ] Markdown formatting works

### ✓ Data Import

- [ ] Template downloads
- [ ] CSV upload works
- [ ] Validation errors shown
- [ ] Success confirmation
- [ ] Dashboard refreshes

### ✓ Recommendations

- [ ] List loads
- [ ] Filters work
- [ ] Accept/Reject functions
- [ ] "Ask AI" integration

### ✓ Reports

- [ ] Generation works
- [ ] PDF creates successfully
- [ ] Download works
- [ ] Content is correct
- [ ] Professional formatting

---

## Common Issues & Solutions

### Issue: "CSRF token mismatch"

**Solution**: Ensure you're logged in and accessing via browser, not curl/Postman

### Issue: "Unauthenticated" on API calls

**Solution**: Check session cookies are being sent

### Issue: No campaigns showing

**Solution**: Run `php artisan db:seed` or use "Sync Mock Data"

### Issue: Chat not responding

**Solution**: Check `.env` has `APP_ENV=local` for mock LLM responses

### Issue: PDF not generating

**Solution**: Check storage permissions: `chmod -R 775 storage`

---

## Next Steps After Testing

1. ✅ All endpoints work → Improve UI design
2. ❌ Some features broken → Debug specific issues
3. 🎨 Ready for presentation → Polish UI/UX
