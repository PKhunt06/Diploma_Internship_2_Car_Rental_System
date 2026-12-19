## Installation

### 1. Requirements

- Apache Web Server
- PHP 7.4 or higher
- MySQL 5.7 or higher / MariaDB
- PHP Extensions: PDO, PDO_MySQL, GD

### 2. Database Setup

1. Open phpMyAdmin.
2. Create a database named `car_rental_system`.
3. Select the newly created database.
4. Import the `car_rental_system.sql` file.
5. Make sure the database tables are imported successfully.

### 3. Database Configuration

1. Open the `config` folder.
2. Copy `database.example.php`.
3. Rename the copied file to `database.php`.
4. Open `database.php`.
5. Enter your local MySQL database credentials.

Example:

```php
$host = 'localhost';
$dbname = 'car_rental_system';
$username = 'root';
$password = '';
```

**Note:** The actual `database.php` file is excluded from this GitHub repository for security reasons.

### 4. Run the Project

1. Place the project folder inside the XAMPP `htdocs` directory.
2. Start Apache and MySQL from XAMPP Control Panel.
3. Import the database.
4. Configure the database connection.
5. Open your browser and visit:

`http://localhost/car_rental_system/`

### 5. Admin Access

Create your own administrator account or configure an administrator account in the database before accessing the admin panel.

**Security Note:** Do not use default or publicly shared administrator credentials.

### 6. Project Structure

The project contains separate directories for:

- `admin/` – Admin dashboard and management modules.
- `ajax/` – AJAX request handling.
- `assets/` – CSS and JavaScript files.
- `config/` – Database configuration.
- `uploads/` – Uploaded car images.
- `docs/` – Internship report and presentation.

