# Dockerfile

# Use the official Nginx-PHP-FPM image as a base
# We choose a version that includes PHP and Nginx pre-configured
FROM php:8.1-fpm-alpine

# Install common PHP extensions (add any others your bot might need)
# e.g., GD for image manipulation, intl for internationalization, etc.
RUN docker-php-ext-install pdo pdo_mysql opcache \
    && docker-php-ext-enable opcache # Enable opcache for performance

# Install Composer
COPY --from=composer:latest /usr/bin/composer /usr/bin/composer

# Set working directory inside the container
WORKDIR /app

# Copy all your application files into the container
COPY . /app

# Install PHP dependencies
# --no-dev: Skips development dependencies
# --optimize-autoloader: Improves performance
# --no-interaction: Prevents Composer from asking questions
RUN composer install --no-dev --optimize-autoloader --no-interaction

# --- Permissions for persistent data files ---
# Ensure users.json and error.log are writable by the web server user (www-data)
# Also set correct permissions for other directories and files
RUN chown -R www-data:www-data /app \
    && chmod 775 /app/users.json \
    && chmod 775 /app/error.log \
    && chmod 755 /app/commands \
    && chmod 644 /app/index.php

# --- Nginx Configuration ---
# Copy the custom Nginx configuration
COPY default.conf /etc/nginx/conf.d/default.conf

# --- Render.com Specifics ---
# Render expects the service to listen on the port specified by the PORT environment variable.
# We'll use this in our Nginx config.
# By default, Render provides this as 10000 for web services.
ENV PORT=8080 # Default to 8080 for local testing, will be overridden by Render

# Expose the port where Nginx will listen
EXPOSE ${PORT}

# --- Entrypoint Script ---
# Create a script to configure Nginx to listen on the dynamic PORT
# and then start both PHP-FPM and Nginx
COPY docker-entrypoint.sh /usr/local/bin/docker-entrypoint.sh
RUN chmod +x /usr/local/bin/docker-entrypoint.sh

# Use the entrypoint script
ENTRYPOINT ["docker-entrypoint.sh"] new user.