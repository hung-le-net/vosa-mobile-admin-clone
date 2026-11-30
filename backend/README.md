# VOSA QN

## Develop environment 

### I.Requirement

```
php version 8.2.x
laravel 10.x
composer 2.6.x
```

### II.Local development config

#### 1.Rename `.env.example` to `.env` 
#### 2.Create db name `vosa` `utf8mb4_unicode_ci` with user and password 
#### 3.Update db information to `.env` these field need to be update: 
```bash
DB_HOST
DB_DATABASE
DB_USERNAME
DB_PASSWORD
```

### III.Run composer
```bash
composer install
```

### IV.Run migration and seeder
```bash
php artisan key:gen
php artisan migrate 
php artisan db:seed
```

### V.Start local
```bash
php artisan serve 
```

# Call APIs with Postman
- Generate token handshake: 
- Structure: `APP_CHANNEL_HOOKS` + `APP_CHANNEL_KEY`  example: APP_CHANNEL_HOOK: web:default, APP_CHANNEL_KEY: default => handshake string: web:defaultdefault
- Link generate https://bcrypt.online
- Cost factor: 10
