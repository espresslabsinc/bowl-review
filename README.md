# 🚽 Bowl Review

A lightweight web application for finding and rating public washrooms. Users can discover nearby washrooms, add new locations, and share reviews to help others find clean and accessible facilities.

## Features

- 🗺️ **Interactive Map**: View washrooms on an interactive map powered by Leaflet
- 📍 **Location-Based**: Find nearby washrooms using your current location
- ⭐ **Rating System**: Rate washrooms with overall, cleanliness, and accessibility scores
- 💬 **Reviews**: Leave detailed reviews to help other users
- 👤 **User Accounts**: Quick and painless sign-up process
- 🔒 **Secure Authentication**: Session-based authentication with secure password hashing
- 📱 **Responsive Design**: Works seamlessly on desktop and mobile devices

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Vanilla JavaScript, HTML5, CSS3
- **Map**: Leaflet.js with OpenStreetMap tiles

## Installation

### Prerequisites

- PHP 7.4 or higher
- MySQL 5.7 or higher
- Apache or Nginx web server
- mod_rewrite enabled (for Apache)

### Setup Instructions

1. **Clone the repository**
   ```bash
   git clone https://github.com/yourusername/bowl-review.git
   cd bowl-review
   ```

2. **Create the database**
   ```bash
   mysql -u root -p < database.sql
   ```

3. **Configure database connection**

   Edit `config.php` and update the database credentials:
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'bowl_review');
   define('DB_USER', 'your_username');
   define('DB_PASS', 'your_password');
   ```

4. **Set up web server**

   **For Apache:**

   Create a `.htaccess` file in the project root:
   ```apache
   RewriteEngine On
   RewriteBase /
   RewriteCond %{REQUEST_FILENAME} !-f
   RewriteCond %{REQUEST_FILENAME} !-d
   RewriteRule ^api/(.*)$ api/$1 [L]
   ```

   Point your Apache document root to the project directory.

   **For Nginx:**

   Add this location block to your nginx config:
   ```nginx
   location / {
       try_files $uri $uri/ /index.html;
   }

   location ~ \.php$ {
       fastcgi_pass unix:/var/run/php/php7.4-fpm.sock;
       fastcgi_index index.php;
       include fastcgi_params;
       fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
   }
   ```

5. **Set permissions**
   ```bash
   chmod 755 api/
   chmod 644 api/*.php
   chmod 644 includes/*.php
   ```

6. **Access the application**

   Open your browser and navigate to:
   ```
   http://localhost/bowl-review/
   ```

## Usage

### For Users

1. **Sign Up**: Click "Sign Up" to create an account with just username, email, and password
2. **Find Washrooms**: Allow location access to see nearby washrooms on the map
3. **View Details**: Click on any washroom marker or card to see full details and reviews
4. **Add Washroom**: Click the map or use the "Add Washroom" button to add a new location
5. **Leave Review**: Rate washrooms on cleanliness, accessibility, and overall experience

### API Endpoints

#### Authentication
- `POST /api/auth.php?action=register` - Register new user
- `POST /api/auth.php?action=login` - Login
- `POST /api/auth.php?action=logout` - Logout
- `GET /api/auth.php?action=me` - Get current user

#### Places
- `GET /api/places.php` - Get all places
- `GET /api/places.php?lat={lat}&lng={lng}&radius={km}` - Get nearby places
- `GET /api/places.php?id={id}` - Get single place
- `POST /api/places.php` - Create place (requires auth)
- `PUT /api/places.php` - Update place (requires auth)
- `DELETE /api/places.php?id={id}` - Delete place (requires auth)

#### Reviews
- `GET /api/reviews.php?place_id={id}` - Get reviews for a place
- `POST /api/reviews.php` - Create review (requires auth)
- `PUT /api/reviews.php` - Update review (requires auth)
- `DELETE /api/reviews.php?id={id}` - Delete review (requires auth)

## Database Schema

### Tables

- **users**: User accounts
- **places**: Washroom locations
- **reviews**: User reviews and ratings
- **sessions**: Authentication sessions

See `database.sql` for complete schema.

## Security Features

- Password hashing using bcrypt
- Session-based authentication
- SQL injection prevention with prepared statements
- XSS protection with input sanitization
- CSRF protection via session validation

## Browser Support

- Chrome 90+
- Firefox 88+
- Safari 14+
- Edge 90+

## Contributing

Contributions are welcome! Please feel free to submit a Pull Request.

## License

This project is open source and available under the MIT License.

## Support

For issues and questions, please open an issue on GitHub.

## Roadmap

- [ ] Email verification
- [ ] Password reset functionality
- [ ] Photo uploads for washrooms
- [ ] Advanced search filters
- [ ] Mobile app (iOS/Android)
- [ ] Social sharing features
- [ ] Accessibility improvements

## Credits

- Map tiles by [OpenStreetMap](https://www.openstreetmap.org/)
- Mapping library by [Leaflet](https://leafletjs.com/)

---

Made with 💙 for the community
