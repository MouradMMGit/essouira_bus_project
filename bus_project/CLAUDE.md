<laravel-boost-guidelines>
# Laravel Application

This repository contains a Laravel application. Complete the following setup before working on the user's request.

## Prerequisites

Verify that PHP and Composer are available:

```sh
php -v
composer -V
```

If either command is unavailable, detect the user's operating system and install the prerequisites with the appropriate command:

macOS:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"
```

Windows PowerShell:

```powershell
Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))
```

Linux:

```sh
/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"
```

After installation, ask the user to restart their terminal. If the agent needs the restarted shell to continue, ask the user to reopen their terminal and rerun their original prompt.

## Agent Setup

Install Laravel Boost from the application root before making application changes:

```sh
composer require laravel/boost --dev
php artisan boost:install
```

Boost replaces these bootstrap instructions with guidelines tailored to the application. After installation, read `AGENTS.md` again and continue with the user's original request using the generated guidelines.
</laravel-boost-guidelines>


this is a group project each one has a role and we are a following this setup
# How we will work on the project, and things to do or avoid

----

### 1. First of all check your php version so its  8.5.12  to avoid php2shell CVE  and work the on same version using the cmd

```bash
 php -v
```
----

### 2.Installing the project on your computer 

```bash 
git clone <this repo url>
cd project-name
cp .env.example .env
composer install
php artisan key:generate
php artisan migrate --seed
php artisan serve

```
* dont forget to configure your database on .env and connect it 
---- 
### 3.Git workflow
```bash
git checkout main
git pull
git checkout -b feature/task_name

git add .
git commit -m "message"
git push -u origin feature/task_name
```
* Open a Pull Request on Github
* Someone reviews it and merges it

---- 
### 4.Things to remember

* If there is a new migration 
update your main  then update your branch running this cmds 
```bash
 git checkout main
 git pull
 git checkout  feature/your_task_name
 git merge main
``` 
```php 
php artisan migrate
```
* Continue working also dont forget to update your branch often

---- 
 
### 5. About Database
* Everyone uses their own local database, no body shares one during development
* Everyone has the same structure(tables and columns) because of migration
* Everyone has the same data because of seeders
* A shared database is only for the final demo
1. ⚠️ Important things to remember
      * new table,changed column               ,or delete  always run a new migration dont ,write it  on your (SGBD) we can't see your updates
     * run
       ```php artisan migrate```
      to test it
     * tell the team about the migration
     * never edit an old migration that was already pushed 
create a new one 

---- 
### 6.Who starts first
1. One person  creates the  Laravel project, layout (navbar and footer), .env.example, route files. Pushes it to main.

2. Everyone else clones it.
3. Then all work at the same time on their own branches
 
| Role | Name  |
| ----- | ------- |
| Front  | Badr     |
| CRUD/Order   | Kaajmar |
| Auth | Mustapha    |
| Payment   | Youssef |

4. if some one is struggling with something we help them
---- 
### 7. Routes and merge conflicts
1. To resolve merge conflicts , conflict means when two people update same lines git writes
both versions with<<<<<<<, =======, >>>>>>>.
most of the time we keep both of them 
delete marker lines and keep working and push
2. the person who merges seconde fixes it
3. to avoid this conflicts if you update a shared file tell your team
5. split routes into one file per area  route for auth one for payment and one for crud 
6. routes/web.php only has require line nobody touches it, this is here is the code for example 
```php 
<?php

use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index']);

require __DIR__.'/auth.php';
require __DIR__.'/order.php';
require __DIR__.'/payment.php';
```
7. agree on URL names, also give routes names
8. to check if someone one used same URL twice run 
``` php
 php artisan route:list
``` 