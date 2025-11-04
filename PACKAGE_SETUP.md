# HealthMonitor Module Package Setup

## ✅ Completed

1. ✅ Updated `composer.json`:
   - Added `faysal0x1/modulas` as dependency
   - Updated namespace to `faysal0x1\HealthMonitor`
   - Updated autoload paths to `src/`
   - Updated PHP version to ^8.3
   - Updated Laravel version to ^11.0||^12.0

2. ✅ Updated `HealthMonitorServiceProvider`:
   - Added `registerWithModulas()` method
   - Registers with Modulas using package namespace: `faysal0x1/healthmonitor-module:healthmonitor`
   - Updated all namespace references to `faysal0x1\HealthMonitor`

3. ✅ Created documentation:
   - Updated README.md with Modulas integration
   - Created RESTRUCTURE.md with migration guide
   - Created PACKAGE_SETUP.md (this file)

## 🔄 Required Next Steps

### 1. Restructure Files (Move to src/)

```bash
cd Modules/HealthMonitor

# Create src directory structure
mkdir -p src/{Console/Commands,Database/{Migrations,Seeders},Facades,Http/{Controllers/{Api},Middleware},Models,Providers,Services}
mkdir -p database/migrations

# Move files
mv Console src/
mv Database/Seeders src/Database/
mv Facades src/
mv Http src/
mv Models src/
mv Providers src/
mv Services src/
mv helpers.php src/

# Move migrations to package root
mv Database/Migrations/* database/migrations/
rmdir Database/Migrations
```

### 2. Update Namespaces in All Files

You need to update namespace from `App\Modules\HealthMonitor\` to `faysal0x1\HealthMonitor\` in:

- All Command files
- All Model files
- All Service files
- All Controller files
- All Middleware files
- Facade file
- Service Provider (already done)

**Quick Fix Script** (run from HealthMonitor directory):

```bash
# Find and replace in all PHP files
find . -type f -name "*.php" -exec sed -i 's/App\\Modules\\HealthMonitor\\/faysal0x1\\HealthMonitor\\/g' {} +
```

Or use your IDE's find/replace:
- Find: `App\Modules\HealthMonitor\`
- Replace: `faysal0x1\HealthMonitor\`
- Scope: `Modules/HealthMonitor/src/**/*.php`

### 3. Update File Paths in Service Provider

The service provider paths are already updated to handle both old and new structures. Once you move to `src/`, it will automatically use the correct paths.

### 4. Update Routes (if needed)

If routes reference namespaced classes, update them:
- `App\Modules\HealthMonitor\` → `faysal0x1\HealthMonitor\`

### 5. Update Views (if needed)

If views reference namespaced classes, update them:
- `App\Modules\HealthMonitor\` → `faysal0x1\HealthMonitor\`

### 6. Test the Package

```bash
# From modulas root
cd Modules/healthmonitor

# Install dependencies
composer install

# Test autoloading
composer dump-autoload

# Run tests (if you have them)
composer test
```

### 7. Publish as Separate Package

Once restructured:

1. **Initialize Git Repository** (if not already):
   ```bash
   cd Modules/healthmonitor
   git init
   git add .
   git commit -m "Initial commit"
   ```

2. **Create GitHub Repository** and push:
   ```bash
   git remote add origin https://github.com/faysal0x1/healthmonitor-module.git
   git branch -M main
   git push -u origin main
   ```

3. **Publish to Packagist**:
   - Go to https://packagist.org
   - Submit the package
   - Package name: `faysal0x1/healthmonitor-module`

## Package Structure (Final)

```
faysal0x1/healthmonitor-module/
├── composer.json
├── README.md
├── LICENSE
├── .gitignore
├── src/
│   ├── Console/
│   │   └── Commands/
│   ├── Database/
│   │   └── Seeders/
│   ├── Facades/
│   │   └── healthmonitor.php
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Api/
│   │   │   └── HealthMonitorController.php
│   │   └── Middleware/
│   ├── Models/
│   ├── Providers/
│   │   └── HealthMonitorServiceProvider.php
│   ├── Services/
│   └── helpers.php
├── config/
│   └── healthmonitor.php
├── database/
│   └── migrations/
├── Routes/
│   ├── web.php
│   ├── api.php
│   └── test.php
└── Resources/
    └── views/
```

## Integration with Modulas

When installed in a Laravel project:

1. **Install via Composer**:
   ```bash
   composer require faysal0x1/healthmonitor-module
   ```

2. **Auto-Registration**:
   - The module automatically registers with Modulas
   - Module key: `faysal0x1/healthmonitor-module:healthmonitor`
   - Appears in `config/modules.php` automatically

3. **Manage via Modulas**:
   ```bash
   # List modules
   php artisan module:manage list

   # Enable/Disable
   php artisan module:manage enable faysal0x1/healthmonitor-module:healthmonitor
   php artisan module:manage disable faysal0x1/healthmonitor-module:healthmonitor
   ```

4. **No Conflicts**:
   - Package namespace ensures uniqueness
   - Can coexist with other modules
   - Each module is independently manageable

## Notes

- The module is currently in the Modulas repository for development
- Once restructured, it should be moved to its own repository
- The `Modules/` directory in Modulas is for development/testing only
- Production modules should be separate Composer packages

