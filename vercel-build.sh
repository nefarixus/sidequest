#!/bin/bash

# Install PHP dependencies
composer install --no-dev --optimize-autoloader

# Install Node dependencies and build assets
npm install
npm run build

# Copy necessary files
echo "Build completed successfully"