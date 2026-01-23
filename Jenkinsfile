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

        stage('Prepare Environment') {
            steps {
                withCredentials([
                    file(credentialsId: 'env-laravel', variable: 'ENV_FILE'),
                    file(credentialsId: 'env-laravel-testing', variable: 'ENV_TEST')
                ]) {
                    bat '''
                    copy %ENV_FILE% .env
                    copy %ENV_TEST% .env.testing
                    '''
                }
            }
        }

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

                docker-compose exec -T -u root app sh -c "mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs"
                docker-compose exec -T -u root app sh -c "chmod -R 775 storage bootstrap/cache"
                docker-compose exec -T -u root app sh -c "chown -R www-data:www-data storage bootstrap/cache"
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
                docker-compose exec -T -u root app php artisan config:clear
                docker-compose exec -T -u root app php artisan cache:clear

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

        stage('Deploy Updated Image (Staging)') {
            steps {
                bat '''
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

                docker-compose exec -T -u root app sh -c "mkdir -p storage/framework/sessions storage/framework/cache storage/framework/views storage/logs"
                docker-compose exec -T -u root app sh -c "chown -R www-data:www-data storage bootstrap/cache"
                docker-compose exec -T -u root app sh -c "chmod -R 775 storage bootstrap/cache"
                '''
            }
        }

        stage('Staging Setup (Migrate & Cache)') {
            steps {
                bat '''
                echo Setup staging...

                docker-compose exec -T -u root app php artisan config:clear
                docker-compose exec -T -u root app php artisan cache:clear

                docker-compose exec -T -u root app php artisan migrate --force
                docker-compose exec -T -u root app php artisan db:seed --class=UserSeeder --force
                '''
            }
        }

        stage('Health Check') {
            steps {
                bat '''
                echo Tunggu container siap...
                ping 127.0.0.1 -n 11 >nul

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
