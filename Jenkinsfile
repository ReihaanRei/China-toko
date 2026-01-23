pipeline {
    agent any

    environment {
        APP_NAME = "laravel-sembako"
        DOCKER_IMAGE = "reihanananta/laravel-app"
        STAGING_URL = "http://localhost:8081"
        HEALTH_ENDPOINT = "/health"
    }

    stages {

        stage('Checkout Source') {
            steps {
                git branch: 'main',
                    url: 'https://github.com/ReihaanRei/China-toko.git'
            }
        }

        stage('Clean Workspace') {
            steps {
                bat '''
                echo [INFO] Cleaning workspace...
                del /F /Q .env 2>nul
                del /F /Q .env.testing 2>nul
                '''
            }
}


        stage('Prepare Environment') {
            steps {
                withCredentials([
                    file(credentialsId: 'env-laravel', variable: 'ENV_FILE'),
                    file(credentialsId: 'env-laravel-testing', variable: 'ENV_TEST')
                ]) {
                    bat '''
                    echo [INFO] Prepare Environment...

                    if exist .env del /F /Q .env
                    if exist .env.testing del /F /Q .env.testing

                    echo [INFO] Copy .env dari Jenkins Credentials...
                    copy /Y "%ENV_FILE%" ".env"

                    echo [INFO] Copy .env.testing dari Jenkins Credentials...
                    copy /Y "%ENV_TEST%" ".env.testing"

                    echo [DEBUG] cek DB_CONNECTION .env
                    findstr /I "DB_CONNECTION" .env

                    echo [DEBUG] cek DB_CONNECTION .env.testing
                    findstr /I "DB_CONNECTION" .env.testing
                    '''
                }
            }
        }


        // ============================
        // CI - BUILD + TEST
        // ============================
        stage('Build & Run Containers (CI)') {
            steps {
                bat '''
                docker-compose down
                docker-compose up -d --build
                '''
            }
        }

        stage('Fix Storage Folder & Permission (CI)') {
            steps {
                bat '''
                echo [FIX] Buat folder storage/framework biar session tidak error...

                docker-compose exec -T -u root app sh -c "mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs || true"
                docker-compose exec -T -u root app sh -c "chown -R www-data:www-data storage bootstrap/cache || true"
                docker-compose exec -T -u root app sh -c "chmod -R 775 storage bootstrap/cache || true"
                '''
            }
        }


        stage('Install Dependencies (Composer inside container)') {
            steps {
                bat '''
                docker-compose exec -T -u root app composer install --no-interaction --prefer-dist
                '''
            }
        }

        stage('Database Migration & Seeder (Testing)') {
            steps {
                bat '''
                echo [TESTING] Clear config cache...

                docker-compose exec -T -u root app rm -f bootstrap/cache/config.php
                docker-compose exec -T -u root app php artisan config:clear

                echo [TESTING] cache:clear optional (jika error jangan stop pipeline)...
                docker-compose exec -T -u root app php artisan cache:clear || exit /b 0

                echo [TESTING] migrate fresh + seed testing...
                docker-compose exec -T -u root app php artisan migrate:fresh --env=testing --force
                docker-compose exec -T -u root app php artisan db:seed --env=testing --class=UserSeeder --force
                '''
            }
        }

        stage('Unit & Feature Testing (Container)') {
            steps {
                bat '''
                docker-compose exec -T -u root app php artisan test --env=testing
                '''
            }
        }

        // ============================
        // BUILD IMAGE + PUSH
        // ============================
        stage('Build Docker Image') {
            steps {
                bat '''
                docker build -t %DOCKER_IMAGE%:latest .
                docker tag %DOCKER_IMAGE%:latest %DOCKER_IMAGE%:%BUILD_NUMBER%
                '''
            }
        }

        stage('Push Image to Registry') {
            steps {
                withCredentials([usernamePassword(
                    credentialsId: 'dockerhub-creds',
                    usernameVariable: 'DOCKER_USER',
                    passwordVariable: 'DOCKER_PASS'
                )]) {
                    bat '''
                    echo %DOCKER_PASS% | docker login -u %DOCKER_USER% --password-stdin
                    docker push %DOCKER_IMAGE%:latest
                    docker push %DOCKER_IMAGE%:%BUILD_NUMBER%
                    '''
                }
            }
        }

        // ============================
        // STAGING DEPLOY
        // ============================
        stage('Deploy Updated Image (Staging)') {
            steps {
                bat '''
                echo [STAGING] Deploy container pakai image terbaru...
                docker-compose down
                docker-compose pull
                docker-compose up -d
                '''
            }
        }

        stage('Fix Storage Permission (Staging)') {
            steps {
                bat '''
                echo [FIX] Permission staging...

                docker-compose exec -T -u root app sh -c "mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs || true"
                docker-compose exec -T -u root app sh -c "chown -R www-data:www-data storage bootstrap/cache || true"
                docker-compose exec -T -u root app sh -c "chmod -R 775 storage bootstrap/cache || true"
                '''
            }
        }


        stage('Staging Setup (Migrate & Seed)') {
            steps {
                bat '''
                echo [STAGING] Setup staging...

                echo [STAGING] Hapus config cache lama biar tidak nyangkut mysql...
                docker-compose exec -T -u root app rm -f bootstrap/cache/config.php

                echo [STAGING] Pastikan Laravel baca .env staging...
                docker-compose exec -T -u root app php artisan config:clear

                echo [STAGING] cache:clear optional (kalau error jangan fail pipeline)...
                docker-compose exec -T -u root app php artisan cache:clear || exit /b 0

                echo [STAGING] MIGRATE + SEED...
                docker-compose exec -T -u root app php artisan migrate --force
                docker-compose exec -T -u root app php artisan db:seed --class=UserSeeder --force
                '''
            }
        }

        stage('Health Check') {
            steps {
                bat '''
                echo Tunggu container siap...
                ping 127.0.0.1 -n 6 >nul

                echo Health check ke %STAGING_URL%%HEALTH_ENDPOINT% ...
                curl -f %STAGING_URL%%HEALTH_ENDPOINT% || (
                    echo Health check gagal, coba ulang 1x...
                    ping 127.0.0.1 -n 6 >nul
                    curl -f %STAGING_URL%%HEALTH_ENDPOINT% || exit /b 1
                )
                '''
            }
        }

        stage('Approve Production') {
            when { branch 'main' }
            steps {
                input message: 'Deploy ke PRODUCTION?'
            }
        }
    }

    post {
        always {
            bat '''
            docker-compose ps
            '''
        }

        success {
            echo "✅ Pipeline SUCCESS - CI/CD berjalan dengan baik"
        }

        failure {
            echo "❌ Pipeline FAILED - Periksa log Jenkins"
        }
    }
}
