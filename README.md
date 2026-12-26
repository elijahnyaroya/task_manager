# TaskManager– Laravel Task & Project Management

TaskManageris a small, clean Laravel application for managing tasks within projects. It was created to meet the supplied task-management brief.

## Features

- Create projects with a name and optional description.
- Select a project from a dropdown and view only its tasks.
- Create, edit and delete tasks.
- Drag and drop tasks in the browser to change their order.
- Priority is automatically saved as `1, 2, 3...` for each project (1 is the top task).
- MySQL persistence using Laravel migrations and Eloquent relationships.
- Server-side validation, CSRF protection, database transactions and project-scoped reorder validation.
- Responsive Bootstrap interface.

## Technology

- PHP 8.3 or later
- Laravel 12
- MySQL 8.0+ (or compatible MySQL/MariaDB version)
- Bootstrap 5
- SortableJS

The project deliberately uses Laravel controllers, models, migrations, routes, Blade templates, validation and Eloquent rather than raw SQL.

## Requirements

Install:

1. PHP 8.3+ with `ctype`, `curl`, `dom`, `fileinfo`, `filter`, `hash`, `mbstring`, `openssl`, `pcre`, `pdo`, `pdo_mysql`, `session`, `tokenizer`, and `xml` extensions.
2. Composer 2.
3. MySQL 8.0+ or a compatible MariaDB server.

Check your PHP version:

```bash
php -v
php -m
composer --version
```

## Installation (Windows / XAMPP / Laragon)

1. Extract the ZIP file into your web projects directory, for example:

   `C:\xampp\htdocs\task-manager`

2. Open a terminal in the `task-manager` directory.

3. Install PHP dependencies:

   ```bash
   composer install
   ```

4. Create the environment file:

   ```bash
   copy .env.example .env
   ```

   On PowerShell you can use:

   ```powershell
   Copy-Item .env.example .env
   ```

5. Create a MySQL database named `task_manager` (utf8mb4 / utf8mb4_unicode_ci recommended).

   ```sql
   CREATE DATABASE task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

6. Update `.env` with your MySQL credentials:

   ```dotenv
   APP_NAME=TaskManager
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://127.0.0.1:8000

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_manager
   DB_USERNAME=root
   DB_PASSWORD=
   ```

7. Generate the application key:

   ```bash
   php artisan key:generate
   ```

8. Run migrations and insert the sample project/tasks:

   ```bash
   php artisan migrate --seed
   ```

9. Start the development server:

   ```bash
   php artisan serve
   ```

10. Open <http://127.0.0.1:8000>.

## Installation (Ubuntu / Apache)

1. Upload and extract the project to a location such as `/var/www/task-manager`.
2. Install dependencies from the project directory:

   ```bash
   cd /var/www/task-manager
   composer install --no-dev --optimize-autoloader
   cp .env.example .env
   ```

3. Create the MySQL database and a dedicated database user:

   ```sql
   CREATE DATABASE task_manager CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'task_manager_user'@'localhost' IDENTIFIED BY 'CHANGE_TO_A_STRONG_PASSWORD';
   GRANT ALL PRIVILEGES ON task_manager.* TO 'task_manager_user'@'localhost';
   FLUSH PRIVILEGES;
   ```

4. Set production environment values in `.env`:

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-domain.example

   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=task_manager
   DB_USERNAME=task_manager_user
   DB_PASSWORD=CHANGE_TO_A_STRONG_PASSWORD
   ```

5. Generate the key and migrate:

   ```bash
   php artisan key:generate
   php artisan migrate --seed --force
   ```

6. Set ownership and permissions (adjust the web server user if it is not `www-data`):

   ```bash
   sudo chown -R www-data:www-data /var/www/task-manager/storage /var/www/task-manager/bootstrap/cache
   sudo chmod -R 775 /var/www/task-manager/storage /var/www/task-manager/bootstrap/cache
   ```

7. Configure Apache's document root to point to **`/var/www/task-manager/public`**, not the project root. Enable `rewrite` and allow `.htaccess` overrides.

   Example virtual host:

   ```apache
   <VirtualHost *:80>
       ServerName tasks.example.com
       DocumentRoot /var/www/task-manager/public

       <Directory /var/www/task-manager/public>
           AllowOverride All
           Require all granted
       </Directory>

       ErrorLog ${APACHE_LOG_DIR}/task-manager-error.log
       CustomLog ${APACHE_LOG_DIR}/task-manager-access.log combined
   </VirtualHost>
   ```

   Then:

   ```bash
   sudo a2enmod rewrite
   sudo apache2ctl configtest
   sudo systemctl reload apache2
   ```

8. Cache production configuration:

   ```bash
   php artisan optimize
   ```

## Reordering behaviour

Each task belongs to one project and has an integer `priority`. The task list is sorted by `priority`, then by ID. When a user drags tasks:

1. SortableJS reads the task IDs in their new visual order.
2. The browser sends the complete ordered ID list and project ID to `POST /tasks/reorder`.
3. Laravel validates the request and verifies that the submitted IDs exactly match the tasks belonging to that project.
4. A database transaction locks the project and task rows and updates priorities to consecutive values beginning at 1.

The backend check prevents a client from submitting IDs from another project or silently omitting tasks. Task deletion also normalizes the remaining priorities.

## Routes

| Method | URL | Purpose | 
|---|---|---|
| GET | `/tasks` | Show selected project's tasks |
| POST | `/projects` | Create a project |
| POST | `/tasks` | Create a task |
| PUT | `/tasks/{task}` | Edit a task |
| DELETE | `/tasks/{task}` | Delete a task |
| POST | `/tasks/reorder` | Save drag-and-drop order |


## Tests

Run the automated feature tests:

```bash
php artisan test
```

The tests cover task creation, priority updates after reordering, and rejection of cross-project task IDs.

## Notes

- The sample seeder creates a `Website Redesign` project with three sample tasks. You can remove or edit the sample data after installation.
- Bootstrap and SortableJS are loaded from CDNs, so the browser needs internet access to load those libraries.
- Authentication and multi-user ownership were not included because they were not requested in the brief. This starter application is intended for a single shared workspace unless authentication/authorization is added before public deployment.
- Do not deploy with `APP_DEBUG=true`.
- Keep `.env` private and never upload it to source control.

## Project structure

```text
task-manager/
├── app/
│   ├── Http/Controllers/
│   │   ├── Controller.php
│   │   ├── ProjectController.php
│   │   └── TaskController.php
│   ├── Models/
│   │   ├── Project.php
│   │   └── Task.php
│   └── Providers/
├── bootstrap/
├── database/
│   ├── migrations/
│   └── seeders/
├── public/css/
├── resources/views/
│   ├── layouts/app.blade.php
│   └── tasks/index.blade.php
├── routes/
├── tests/Feature/
├── .env.example
├── artisan
├── composer.json
└── README.md

```
