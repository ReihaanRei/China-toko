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
                    url: 'https://github.com/ReihaanRei/China-toko'
            }
        }

        stage('Prepare Environment') {
            steps {
                withCredentials([file(credentialsId: 'env-laravel', variable: 'ENV_FILE')]) {
                    sh '''
                    cp $ENV_FILE .env
                    '''
                }
            }
        }

        stage('Install Dependencies') {
            steps {
                sh '''
                composer install --no-interaction --prefer-dist
                '''
            }
        }

        stage('Run Migration & Seeder') {
            steps {
                sh '''
                php artisan key:generate
                php artisan migrate --force
                php artisan db:seed --force
                '''
            }
        }

        stage('Unit & Feature Testing') {
            steps {
                sh '''
                php artisan test --coverage-html coverage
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
                sh '''
                docker build -t $DOCKER_IMAGE:latest .
                docker tag $DOCKER_IMAGE:latest $DOCKER_IMAGE:${BUILD_NUMBER}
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
                    sh '''
                    echo $DOCKER_PASS | docker login -u $DOCKER_USER --password-stdin
                    docker push $DOCKER_IMAGE:latest
                    docker push $DOCKER_IMAGE:${BUILD_NUMBER}
                    '''
                }
            }
        }

        stage('Deploy to Staging') {
            steps {
                sh '''
                docker-compose down
                docker-compose pull
                docker-compose up -d
                '''
            }
        }

        stage('Health Check') {
            steps {
                sh '''
                sleep 10
                curl -f $STAGING_URL || exit 1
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
