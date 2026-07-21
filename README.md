# Emergency Reporting System (Backend API)

A high-performance, secure PHP RESTful API engineered to handle real-time emergency reporting, location tracking, and incident triage. This backend powers mobile and web applications used by citizens and emergency responders.

## 🚨 Features

*   **Instant Incident Reporting:** Endpoints to submit emergency logs with descriptions and priority levels.
*   **Geolocation Support:** Stores and processes precise GPS data (latitude and longitude) for map rendering.
*   **Media Upload Handling:** Supports secure uploads for photographic or video evidence from the scene.
*   **Responder Dispatch:** Categorizes incidents to assign the nearest police, fire, or medical unit.
*   **Status Tracking:** Real-time updates on incident resolution statuses (e.g., Pending, Dispatched, Resolved).

## 🛠️ Tech Stack

*   **Language:** PHP 8.x
*   **Database:** MySQL (with Spatial extensions for GIS/Location data)
*   **Data Format:** JSON
*   **Security:** SHA-256 Hashing, Input Sanitization, and Rate Limiting

## 📋 Prerequisites

*   PHP 8.0 or higher
*   MySQL 8.0+ (highly recommended for spatial data queries)
*   Apache / Nginx Web Server
*   `fileinfo` extension enabled in PHP (for secure media verification)

## 🔧 Installation & Setup

1. **Clone the repository:**
   ```bash
   git clone https://github.com
   cd emergency-reporting-system
   ```

2. **Configure Database Settings:**
   * Open the database connection configuration file (e.g., `config/database.php`).
   * Provide your live or local MySQL credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'your_db_user');
   define('DB_PASS', 'your_db_password');
   define('DB_NAME', 'emergency_system_db');
   ```

3. **Set Up Storage Permissions:**
   * Ensure your media uploads directory is writable by the server:
   ```bash
   chmod -R 775 uploads/
   ```

4. **Import the Database Structure:**
   * Import the `schema.sql` template into your MySQL dashboard to generate the tables.

## 🛣️ API Endpoints




## 📄 License

This software is distributed under the MIT License. See `LICENSE` for details.
