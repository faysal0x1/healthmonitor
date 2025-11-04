# Restructuring HealthMonitor Module to Package Structure

To make this a proper Composer package, you need to restructure the files from the current structure to a `src/` based structure.

## Current Structure → Package Structure

```
Current:                          New:
├── Console/                      ├── src/
│   └── Commands/                │   ├── Console/
│                               │   │   └── Commands/
├── Database/                    │   ├── Database/
├── Facades/                     │   ├── Facades/
├── Http/                        │   ├── Http/
├── Models/                      │   ├── Models/
├── Providers/                   │   ├── Providers/
├── Services/                    │   ├── Services/
├── config/                      │   └── helpers.php
├── helpers.php                  ├── config/
└── Routes/                      ├── database/
                                    │   └── migrations/
                                    └── README.md
```

## Steps to Restructure

1. **Create src directory**:
   ```bash
   mkdir -p src
   ```

2. **Move files to src/**:
   ```bash
   # Move all PHP directories
   mv Console src/
   mv Database src/
   mv Facades src/
   mv Http src/
   mv Models src/
   mv Providers src/
   mv Services src/
   mv helpers.php src/
   ```

3. **Update namespace in all files**:
   - Replace `App\Modules\HealthMonitor` with `faysal0x1\HealthMonitor`
   - Use find/replace in your IDE

4. **Move database migrations**:
   ```bash
   mkdir -p database/migrations
   mv src/Database/Migrations/* database/migrations/
   ```

5. **Update file paths in service provider**:
   - Update `__DIR__` references to point to correct locations
   - Routes: `__DIR__.'/../Routes/` → Keep as is if Routes stays at root, or move to src/

6. **Update composer.json autoload** (already done):
   - Already points to `faysal0x1\HealthMonitor\\`: `src/`

## Namespace Updates Needed

All files need namespace updated from:
- `App\Modules\HealthMonitor\` → `faysal0x1\HealthMonitor\`

Files to update:
- All files in Console/Commands/
- All files in Models/
- All files in Services/
- All files in Http/Controllers/
- All files in Http/Middleware/
- Facades/HealthMonitor.php
- Providers/HealthMonitorServiceProvider.php

## Quick Migration Script

You can use this PHP script to help migrate:

```php
<?php
// migrate-namespaces.php
$files = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(__DIR__ . '/src')
);

foreach ($files as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $content = file_get_contents($file->getPathname());
        $content = str_replace(
            'App\\Modules\\HealthMonitor\\',
            'faysal0x1\\HealthMonitor\\',
            $content
        );
        file_put_contents($file->getPathname(), $content);
    }
}
```

## After Restructuring

1. Run `composer dump-autoload`
2. Test the module registration with Modulas
3. Verify all commands work
4. Check that routes load correctly

## Publishing

Once restructured, you can:
- Publish to Packagist as `faysal0x1/healthmonitor-module`
- Install via `composer require faysal0x1/healthmonitor-module`
- It will automatically register with Modulas using package namespace

