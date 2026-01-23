pipeline {
    agent any

    environment {
        APP_NAME = "laravel-sembako"
        DOCKER_IMAGE = "reihanananta/laravel-app"
        STAGING_URL = "http://localhost:8000"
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

        stage('Install Dependencies') {
            steps {
                bat '''
                composer install --no-interaction --prefer-dist
                '''
            }
        }

        stage('Build & Run Containers (Staging)') {
            steps {
                bat '''
                docker-compose down
                docker-compose up -d --build
                '''
            }
        }

        stage('Run Migration & Seeder (Container)') {
            steps {
                bat '''
                docker-compose exec -T app php artisan migrate --force
                docker-compose exec -T app php artisan db:seed --class=UserSeeder --force
                '''
            }
        }

        stage('Unit & Feature Testing (Container)') {
            steps {
                bat '''
                docker-compose exec -T app php artisan test --coverage-html coverage
                '''
            }
            post {
                always {
                    publishHTML(target: [
                        reportDir: 'coverage',
                        reportFiles: 'index.html',
                        reportName: 'Laravel Test Coverage'
                    ])
                }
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

        stage('Health Check') {
            steps {
                bat '''
                timeout /t 10
                curl -f %STAGING_URL% || exit /b 1
                '''
            }
        }

        stage('Approve Production') {
            when {
                branch 'main'
            }
            steps {
                input message: 'Deploy ke PRODUCTION?'
            }
        }
    }

    post {
        success {
            echo "✅ Pipeline SUCCESS - Aplikasi siap digunakan"
        }
        failure {
            echo "❌ Pipeline FAILED - Cek log Jenkins"
        }
    }
}
