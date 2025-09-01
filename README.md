# EduLearn - Online Learning Platform

EduLearn is a comprehensive online learning platform that allows users to enroll in courses, take lessons, complete quizzes, and track their learning progress.

## Features

### For Students
- **User Registration & Authentication**: Secure signup and login system
- **Course Catalog**: Browse and search for available courses
- **Course Enrollment**: Enroll in courses of interest
- **Interactive Lessons**: View lesson content with multimedia support
- **Quizzes & Assessments**: Take quizzes with immediate feedback
- **Progress Tracking**: Monitor course progress and quiz results
- **User Dashboard**: Personalized dashboard with enrolled courses and performance metrics
- **Profile Management**: Update personal information with auto-generated profile pictures

### For Administrators
- **Full CRUD Operations**: Manage users, courses, categories, lessons, and quizzes
- **Content Management**: Add and edit course materials
- **Question Bank**: Create questions manually or import via CSV
- **User Management**: View and manage all registered users
- **Analytics**: Track user progress and quiz results
- **Bulk Operations**: Import questions in bulk using CSV files

## Technical Features

- **Responsive Design**: Works on desktop, tablet, and mobile devices
- **Secure Authentication**: Password hashing and session management
- **File Upload Support**: For course images and question content
- **CSV Import**: Bulk question import functionality
- **Pagination**: Efficient data loading for large datasets
- **Image Processing**: Dynamic profile picture generation
- **Database Management**: Efficient MySQL database structure

## Installation Guide

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)
- Composer (for optional package management)

### Step-by-Step Installation

1. **Download and Extract**
   ```bash
   git clone <repository-url>
   cd edulearn
   ```

2. **Database Setup**
   ```sql
   CREATE DATABASE edulearn;
   CREATE USER 'edulearn_user'@'localhost' IDENTIFIED BY 'secure_password';
   GRANT ALL PRIVILEGES ON edulearn.* TO 'edulearn_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

3. **Configuration**
   - Copy `config/config.example.php` to `config/config.php`
   - Update database credentials in `config/config.php`:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'edulearn');
   define('DB_USER', 'edulearn_user');
   define('DB_PASS', 'secure_password');
   ```

4. **Database Import**
   - Import the provided SQL file to create tables:
   ```bash
   mysql -u username -p edulearn < database/edulearn.sql
   ```

5. **File Permissions**
   ```bash
   chmod 755 uploads/
   chmod 755 cache/
   ```

6. **Web Server Configuration**
   - Set document root to the public directory
   - Ensure mod_rewrite is enabled for Apache
   - For Nginx, add appropriate rewrite rules

7. **Access the Application**
   - Open your browser and navigate to the installation URL
   - Register a new account or use default admin credentials

## Default Admin Account

- **Email**: admin@example.com
- **Password**: password (change after first login)

## CSV Import Format

For bulk question import, use the following CSV format:

```csv
Question,Option A,Option B,Option C,Option D,Correct Answer
What is 2+2?,4,5,6,7,a
What is the capital of France?,Paris,London,Berlin,Madrid,a
What is HTML used for?,Web development,Data analysis,Graphic design,Video editing,a
```

### CSV Format Rules:
1. First row should contain headers (will be auto-detected and skipped)
2. Minimum required columns: Question, Option A, Option B, Correct Answer
3. Optional columns: Option C, Option D
4. Correct Answer can be:
   - Letter format (a, b, c, d)
   - Exact match to option text

## Database Structure

### Main Tables
- **users**: User accounts and profiles
- **categories**: Course categories
- **courses**: Course information
- **lessons**: Lesson content for courses
- **quizzes**: Quiz definitions
- **questions**: Quiz questions
- **enrollments**: User course enrollments
- **quiz_results**: Quiz attempt results
- **user_quiz_progress**: Track quiz completion status

## Security Features

- Password hashing using PHP password_hash()
- SQL injection prevention with PDO prepared statements
- XSS protection with htmlspecialchars() output encoding
- CSRF protection for forms
- Session management and validation
- File upload validation and restrictions
- Role-based access control

## Performance Optimizations

- Database indexing on frequently queried columns
- Pagination for large datasets
- Efficient SQL queries with proper joins
- Client-side caching where appropriate
- Image optimization and resizing

## Browser Support

- Chrome (latest)
- Firefox (latest)
- Safari (latest)
- Edge (latest)
- Mobile browsers (iOS Safari, Chrome Mobile)

## Troubleshooting

### Common Issues

1. **File Upload Errors**
   - Check upload directory permissions
   - Verify PHP file_uploads setting is enabled
   - Check upload_max_filesize in php.ini

2. **Database Connection Issues**
   - Verify database credentials in config.php
   - Check MySQL server is running
   - Confirm database user has proper privileges

3. **CSV Import Problems**
   - Ensure CSV format matches the template
   - Check file encoding (UTF-8 recommended)
   - Verify column headers match expected format

### Getting Support

If you encounter issues:
1. Check the error logs in your server environment
2. Verify all installation steps were completed
3. Ensure your server meets the minimum requirements
4. Check the FAQ section in the admin panel

## Contributing

We welcome contributions to EduLearn. Please follow these steps:

1. Fork the repository
2. Create a feature branch
3. Make your changes
4. Test thoroughly
5. Submit a pull request

## License

This project is licensed under the MIT License - see the LICENSE file for details.

## Version History

- **v1.0.0** (Current)
  - Initial release with core functionality
  - User management system
  - Course and lesson management
  - Quiz system with CSV import
  - Progress tracking

## Future Enhancements

- Video streaming capabilities
- Live classroom functionality
- Certificate generation
- Mobile application
- Advanced analytics and reporting
- Integration with payment gateways
- Social learning features
- API for third-party integrations

## Acknowledgments

- Bootstrap for responsive UI components
- Font Awesome for icons
- PHP community for excellent documentation
- All contributors and testers

---

For additional documentation, please refer to the help section within the application admin panel.