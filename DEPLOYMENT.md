# Deployment Guide - User Management Dashboard

This guide provides instructions for deploying the Laravel + Vue.js application using Docker and Render.com.

## Table of Contents
1. [Local Development with Docker](#local-development-with-docker)
2. [Deploying to Render.com](#deploying-to-rendercom)
3. [Manual Docker Deployment](#manual-docker-deployment)
4. [Troubleshooting](#troubleshooting)

---

## Local Development with Docker

### Prerequisites
- Docker and Docker Compose installed
- Git installed

### Steps

1. **Clone the repository**
   ```bash
   git clone <your-repo-url>
   cd user_management_dashboard
   ```

2. **Create environment file**
   ```bash
   cp .env.example .env
   ```

3. **Generate application key**
   The application key will be generated automatically on first run, or you can generate it manually:
   ```bash
   docker-compose run --rm app php artisan key:generate
   ```

4. **Start the application**
   ```bash
   docker-compose up -d
   ```

5. **Access the application**
   - Application: http://localhost:8080
   - Database: localhost:5432

6. **Stop the application**
   ```bash
   docker-compose down
   ```

7. **View logs**
   ```bash
   docker-compose logs -f app
   ```

---

## Deploying to Render.com

Render.com offers a straightforward deployment process with their `render.yaml` blueprint.

### Option 1: Deploy with render.yaml (Recommended)

1. **Create a Render.com account** at https://render.com

2. **Push your code to GitHub**
   ```bash
   git add .
   git commit -m "Add deployment configuration"
   git push origin main
   ```

3. **Create a New Blueprint Instance**
   - Go to your Render dashboard
   - Click "New" → "Blueprint"
   - Connect your GitHub repository
   - Render will automatically detect the `render.yaml` file
   - Click "Apply" to create both the database and web service

4. **Wait for deployment**
   - Render will automatically:
     - Create a PostgreSQL database
     - Build your Docker image
     - Deploy your application
     - Run migrations on startup

5. **Access your application**
   - Your app will be available at: `https://user-management-app.onrender.com`
   - Or the custom URL provided by Render

### Option 2: Manual Render.com Deployment

If you prefer to set up services manually:

#### Step 1: Create PostgreSQL Database

1. In Render dashboard, click "New" → "PostgreSQL"
2. Configure:
   - Name: `user-management-db`
   - Database: `laravel_db`
   - User: `laravel_user`
   - Region: Choose closest to your users
   - Plan: Free or Starter
3. Click "Create Database"
4. Save the connection details (Internal Database URL)

#### Step 2: Create Web Service

1. In Render dashboard, click "New" → "Web Service"
2. Connect your GitHub repository
3. Configure:
   - Name: `user-management-app`
   - Region: Same as database
   - Branch: `main`
   - Runtime: Docker
   - Plan: Free or Starter

4. Add Environment Variables:
   ```
   APP_NAME=User Management Dashboard
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:GENERATE_THIS_KEY
   APP_URL=https://your-app.onrender.com

   DB_CONNECTION=pgsql
   DB_HOST=<from database internal connection>
   DB_PORT=5432
   DB_DATABASE=laravel_db
   DB_USERNAME=laravel_user
   DB_PASSWORD=<from database>

   SESSION_DRIVER=database
   CACHE_STORE=database
   QUEUE_CONNECTION=database
   LOG_CHANNEL=stderr
   LOG_LEVEL=info
   ```

5. Click "Create Web Service"

#### Step 3: Generate APP_KEY

After first deployment:
1. Go to your web service in Render dashboard
2. Click "Shell" tab
3. Run:
   ```bash
   php artisan key:generate --show
   ```
4. Copy the generated key
5. Go to "Environment" tab
6. Update `APP_KEY` with the generated value
7. Save and redeploy

---

## Manual Docker Deployment

For deploying to other cloud providers (AWS, DigitalOcean, etc.):

### Build the Docker Image

```bash
docker build -t user-management-app .
```

### Tag and Push to Container Registry

For Docker Hub:
```bash
docker tag user-management-app your-username/user-management-app:latest
docker push your-username/user-management-app:latest
```

For AWS ECR:
```bash
aws ecr get-login-password --region region | docker login --username AWS --password-stdin aws_account_id.dkr.ecr.region.amazonaws.com
docker tag user-management-app:latest aws_account_id.dkr.ecr.region.amazonaws.com/user-management-app:latest
docker push aws_account_id.dkr.ecr.region.amazonaws.com/user-management-app:latest
```

### Run the Container

```bash
docker run -d \
  -p 8080:8080 \
  -e APP_ENV=production \
  -e APP_KEY=base64:your-generated-key \
  -e DB_HOST=your-db-host \
  -e DB_PORT=5432 \
  -e DB_DATABASE=laravel_db \
  -e DB_USERNAME=your-db-user \
  -e DB_PASSWORD=your-db-password \
  --name user-management-app \
  user-management-app:latest
```

---

## Environment Variables

### Required Variables

| Variable | Description | Example |
|----------|-------------|---------|
| APP_ENV | Application environment | `production` |
| APP_KEY | Application encryption key | `base64:random-key-here` |
| APP_URL | Application URL | `https://yourapp.com` |
| DB_HOST | Database host | `postgres.internal` |
| DB_PORT | Database port | `5432` |
| DB_DATABASE | Database name | `laravel_db` |
| DB_USERNAME | Database user | `laravel_user` |
| DB_PASSWORD | Database password | `secure-password` |

### Optional Variables

| Variable | Description | Default |
|----------|-------------|---------|
| APP_DEBUG | Enable debug mode | `false` |
| LOG_CHANNEL | Log channel | `stderr` |
| LOG_LEVEL | Log level | `info` |
| SESSION_DRIVER | Session driver | `database` |
| CACHE_STORE | Cache store | `database` |
| QUEUE_CONNECTION | Queue connection | `database` |

---

## Troubleshooting

### Application won't start

1. **Check logs:**
   ```bash
   # Docker Compose
   docker-compose logs -f app

   # Render.com
   Check the "Logs" tab in your web service
   ```

2. **Common issues:**
   - **Missing APP_KEY**: Generate one with `php artisan key:generate`
   - **Database connection failed**: Verify database credentials
   - **Permission errors**: Ensure storage directories are writable

### Database migrations fail

1. **Check database connection:**
   ```bash
   docker-compose exec app php artisan migrate:status
   ```

2. **Manually run migrations:**
   ```bash
   docker-compose exec app php artisan migrate --force
   ```

### Frontend assets not loading

1. **Rebuild frontend assets:**
   ```bash
   docker-compose down
   docker-compose build --no-cache
   docker-compose up -d
   ```

2. **Check Vite build output** in the build logs

### Performance issues

1. **Optimize application:**
   ```bash
   docker-compose exec app php artisan config:cache
   docker-compose exec app php artisan route:cache
   docker-compose exec app php artisan view:cache
   ```

2. **Consider upgrading** to a paid Render.com plan for better performance

### Database connection timeout

1. **Increase wait time** in `docker/start.sh`:
   ```bash
   until nc -z -v -w60 $DB_HOST ${DB_PORT:-5432}
   ```

2. **Check database is running:**
   ```bash
   docker-compose ps db
   ```

---

## Maintenance

### Viewing Application Logs

```bash
# All services
docker-compose logs -f

# Just the app
docker-compose logs -f app

# Last 100 lines
docker-compose logs --tail=100 app
```

### Running Artisan Commands

```bash
docker-compose exec app php artisan <command>
```

Examples:
```bash
# Clear cache
docker-compose exec app php artisan cache:clear

# Run migrations
docker-compose exec app php artisan migrate

# Create a new user
docker-compose exec app php artisan tinker
```

### Database Backup

```bash
# Export database
docker-compose exec db pg_dump -U laravel laravel > backup.sql

# Import database
docker-compose exec -T db psql -U laravel laravel < backup.sql
```

---

## Support

If you encounter issues:

1. Check the logs first
2. Verify all environment variables are set correctly
3. Ensure the database is accessible
4. Check Render.com status page: https://status.render.com

For more help:
- Laravel Documentation: https://laravel.com/docs
- Render Documentation: https://render.com/docs
- Docker Documentation: https://docs.docker.com
