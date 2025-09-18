# Pageant Management System

A comprehensive web-based pageant management system built with PHP and MySQL, featuring role-based access control, real-time scoring, and comprehensive judging workflows.

## Features

### 🔧 Admin Features
- **Dashboard**: Real-time overview with statistics cards showing contestants, judges, rounds, and scoring progress
- **Contestant Management**: Complete CRUD operations for contestant profiles, photos, and status management
- **Judge Management**: Add, edit, delete judges with password reset capabilities
- **Rounds & Criteria Management**: Create judging rounds with weighted scoring criteria and flexible point systems
- **Results & Rankings**: Real-time leaderboard with export functionality and round finalization
- **System Settings**: Customizable colors, system name, and configuration options

### ⚖️ Judge Features
- **Secure Dashboard**: Role-based authentication with personalized statistics
- **Contestant Viewing**: Detailed contestant profiles with search, filter, and modal view capabilities
- **Scoring Interface**: Intuitive scoring with auto-save functionality and criteria-based inputs
- **Submission Module**: Review and finalize scores with validation and locking mechanisms
- **Progress Tracking**: Monitor scoring completion status across all rounds

### 👑 Contestant Features
- **Profile Registration**: Complete profile setup with photo upload capabilities
- **Status Tracking**: View application status and approval workflow

## Technical Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5.3, Font Awesome 6.0
- **Server**: Apache (XAMPP compatible)

## Installation

### Prerequisites
- XAMPP or similar LAMP/WAMP stack
- PHP 7.4 or higher
- MySQL 5.7 or higher

### Setup Instructions

1. **Clone/Download** the project to your XAMPP htdocs directory:
   ```
   c:\xampp\htdocs\PAGENT_G8\
   ```

2. **Database Setup**:
   - Start Apache and MySQL in XAMPP
   - Open phpMyAdmin (http://localhost/phpmyadmin)
   - Import the database schema from `database/schema.sql`
   - The script will create the database and default admin user

3. **Configuration**:
   - Update database credentials in `config/database.php` if needed
   - Modify `BASE_URL` in `config/config.php` to match your setup

4. **File Permissions**:
   - Ensure the `uploads/` directory is writable
   - The system will auto-create subdirectories as needed

5. **Access the System**:
   - Public Site: `http://localhost/PAGENT_G8/public/`
   - Admin Login: `http://localhost/PAGENT_G8/auth/login.php`

## Default Login Credentials

### Admin Account
- **Username**: `admin`
- **Password**: `admin123`
- **Email**: `admin@pageant.com`
- **Role**: Administrator

### Judge Account (Sample)
- **Username**: `judge1`
- **Password**: `judge123`
- **Email**: `judge1@pageant.com`
- **Role**: Judge

**⚠️ Important**: Change default passwords immediately after first login!

### Setup Scripts
Run these files to create/reset accounts:
- `create_admin.php` - Creates or updates admin account
- `create_judge.php` - Creates sample judge account

## Directory Structure

```
PAGENT_G8/
├── admin/              # Admin panel pages
├── auth/               # Authentication (login/logout)
├── config/             # Configuration files
├── contestant/         # Contestant portal
├── database/           # Database schema
├── judge/              # Judge panel
├── models/             # PHP model classes
├── public/             # Public website
└── uploads/            # File uploads (auto-created)
    ├── profiles/       # Profile photos
    ├── documents/      # Document uploads
    └── temp/           # Temporary files
```

## Key Features Explained

### Auto-Save Scoring
- Judges' scores are automatically saved as they type
- No data loss if internet connection drops
- Draft vs. finalized score states

### Security Features
- CSRF protection on all forms
- SQL injection prevention with prepared statements
- File upload validation and restrictions
- Session-based authentication
- Role-based access control

### Bulk Upload System
- Excel/CSV import for contestant data
- Data validation and error reporting
- Automatic contestant number generation

### Public Voting
- IP-based vote restrictions (one vote per IP per contestant)
- Real-time vote counting
- Admin-controlled voting enable/disable

## User Roles

### Admin
- Full system access
- User management
- System configuration
- Bulk operations

### Judge
- Scoring interface access
- View own scores and rankings
- Profile management

### Contestant
- Profile management
- Document uploads
- View announcements
- Contact admin

### Staff (Optional)
- Limited admin functions
- Assist with contestant management

## API Endpoints

The system includes AJAX endpoints for:
- Auto-save scoring: `judge/api/auto_save.php`
- Live updates: Various real-time data endpoints
- File uploads: Secure upload handling

## Customization

### Themes
- Modify CSS in individual page `<style>` sections
- Bootstrap 5 classes for responsive design
- Gradient themes easily customizable

### Scoring Criteria
- Flexible criteria system per round
- Weighted scoring support
- Custom maximum scores per criteria

### Announcements
- Target specific user groups
- Priority levels (low, medium, high)
- Rich text content support

## Troubleshooting

### Common Issues

1. **Database Connection Error**:
   - Check MySQL service is running
   - Verify credentials in `config/database.php`

2. **File Upload Issues**:
   - Check PHP upload limits in `php.ini`
   - Ensure uploads directory permissions

3. **Session Issues**:
   - Clear browser cookies
   - Check PHP session configuration

4. **Permission Denied**:
   - Verify file/folder permissions
   - Check Apache configuration

### Performance Optimization

- Enable PHP OPcache
- Optimize MySQL queries with indexes (included in schema)
- Use CDN for Bootstrap/FontAwesome in production
- Implement database connection pooling for high traffic

## Security Considerations

- Change default admin password
- Use HTTPS in production
- Regular database backups
- Monitor file upload directory
- Implement rate limiting for voting
- Regular security updates

## Support

For technical support or feature requests:
1. Check this documentation
2. Review the code comments
3. Test in a development environment first

## License

This project is provided as-is for educational and pageant management purposes.

---

**Built with ❤️ for pageant organizers worldwide**
