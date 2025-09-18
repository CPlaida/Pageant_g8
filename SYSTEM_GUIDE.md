# Pageant System - Complete Usage Guide

## Quick Start Guide

### 1. Initial Setup
```bash
# Start XAMPP services
- Apache
- MySQL

# Access setup scripts
http://localhost/Pageant_g8/create_admin.php
http://localhost/Pageant_g8/create_judge.php
```

### 2. Login URLs
- **Admin Panel**: `http://localhost/Pageant_g8/auth/login.php`
- **Judge Panel**: `http://localhost/Pageant_g8/auth/login.php`
- **Public Site**: `http://localhost/Pageant_g8/public/index.php`

## Admin Workflow

### Step 1: System Configuration
1. Login as admin (`admin` / `admin123`)
2. Go to Dashboard → Settings (gear icon)
3. Configure:
   - System Name
   - Primary/Secondary Colors
   - Competition Details

### Step 2: Create Rounds & Criteria
1. Navigate to **Rounds & Criteria**
2. Click **Add Round**
3. Set up judging categories:
   - Round Name (e.g., "Evening Gown", "Talent")
   - Description
   - Round Order
   - Status (Upcoming/Active/Completed)
4. Add criteria for each round:
   - Criteria Name (e.g., "Presentation", "Technique")
   - Weight Percentage (must total 100% per round)
   - Max Score (e.g., 10, 100)

### Step 3: Add Judges
1. Go to **Judges** section
2. Click **Add Judge**
3. Fill in judge details:
   - Name, Username, Email
   - Password (they can change later)
4. Judges automatically get access to scoring interface

### Step 4: Add Contestants
1. Navigate to **Contestants**
2. Click **Add Contestant**
3. Enter contestant information:
   - Personal details
   - Upload profile photo
   - Set status (Pending/Qualified/Disqualified)

### Step 5: Manage Competition
1. **Activate Rounds**: Change status from "Upcoming" to "Active"
2. **Monitor Progress**: Use Results & Rankings to track scoring
3. **Export Results**: Download CSV reports
4. **Finalize Rounds**: Lock scores when judging is complete

## Judge Workflow

### Step 1: Login & Dashboard
1. Login with judge credentials
2. Dashboard shows:
   - Number of contestants to score
   - Categories assigned
   - Scoring progress

### Step 2: View Contestants
1. Click **View Contestants** or navigate to Contestants
2. Browse contestant profiles:
   - Use search/filter options
   - Click contestant for detailed modal view
   - Review photos and information

### Step 3: Score Contestants
1. Return to Dashboard
2. Select active round from dropdown
3. Score each contestant:
   - Enter scores for each criteria
   - Scores auto-save as you type
   - Add optional comments
4. Scores are saved as drafts until final submission

### Step 4: Submit Final Scores
1. Navigate to **Submission** module
2. Review all scores by round
3. Check completion progress
4. Click **Submit Final Scores** to lock
5. Once submitted, scores cannot be changed

## Key Features Explained

### Auto-Save Functionality
- Scores automatically save every few seconds
- No data loss if connection drops
- Visual indicators show save status

### Real-Time Results
- Admin can monitor live scoring progress
- Leaderboard updates automatically
- Export functionality available anytime

### Security Features
- Role-based access control
- CSRF protection on forms
- Session management
- Password hashing

### Responsive Design
- Works on desktop, tablet, mobile
- Bootstrap 5 framework
- Modern gradient UI

## Troubleshooting

### Common Issues

**Can't Login**
- Check username/password spelling
- Ensure account exists (run setup scripts)
- Clear browser cache/cookies

**Scores Not Saving**
- Check internet connection
- Refresh page and try again
- Contact admin if persistent

**Photos Not Uploading**
- Check file size (max 5MB typically)
- Use JPG, PNG formats only
- Ensure uploads folder is writable

**Database Errors**
- Verify MySQL is running in XAMPP
- Check database connection in config files
- Import schema.sql if needed

### Performance Tips
- Use modern browsers (Chrome, Firefox, Edge)
- Stable internet connection for auto-save
- Don't use browser back button during scoring

## System Architecture

### File Structure
```
Pageant_g8/
├── admin/
│   ├── includes/          # Shared components
│   │   ├── sidebar.php    # Reusable sidebar
│   │   └── admin_styles.php # Shared CSS
│   ├── dashboard.php      # Admin main page
│   ├── contestants.php    # Contestant management
│   ├── judges.php         # Judge management
│   ├── rounds.php         # Rounds & criteria
│   └── results.php        # Results & rankings
├── judge/
│   ├── api/              # AJAX endpoints
│   ├── dashboard.php     # Judge main page
│   ├── contestants.php   # View contestants
│   └── submission.php    # Submit scores
├── auth/                 # Login/logout
├── config/              # Database & settings
├── models/              # PHP classes
└── uploads/             # File storage
```

### Database Tables
- `users` - Admin, judge, contestant accounts
- `contestants` - Contestant profiles
- `rounds` - Competition rounds
- `criteria` - Scoring criteria per round
- `scores` - Individual judge scores
- `settings` - System configuration

## Customization Options

### Styling
- Edit `admin/includes/admin_styles.php` for global changes
- Modify CSS variables for color schemes
- Bootstrap classes for responsive adjustments

### Functionality
- Add new criteria types in rounds.php
- Extend scoring ranges as needed
- Customize dashboard statistics

### Security
- Change default passwords immediately
- Use HTTPS in production
- Regular database backups
- Monitor file uploads

---

**For technical support, refer to code comments and this documentation.**
