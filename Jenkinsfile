pipeline {
    agent any

    environment {
        APP_NAME = "laravel-sembako"
        DOCKER_IMAGE = "reihanananta/laravel-app"
        STAGING_URL = "http://localhost:8000"
        HEALTH_ENDPOINT = "/health"
        COMPOSE_HTTP_TIMEOUT = "300"
        DOCKER_CLIENT_TIMEOUT = "300"
        IMAGE_TAG = "${BUILD_NUMBER}"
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
        stage('Build and Run Containers (CI)') {
            steps {
                script {
                    retry(3) {
                        bat '''
                        echo [CI] Build and Run Containers...
                        docker-compose -f docker-compose.ci.yml down
                        docker-compose -f docker-compose.ci.yml up -d --build
                        '''
                    }
                }
            }
        }

        stage('Wait DB Ready (CI)') {
            steps {
                bat '''
                echo [CI] Tunggu Postgres siap...
                docker-compose -f docker-compose.ci.yml exec -T db sh -c "until pg_isready -U postgres -d dbkevin; do echo 'waiting for postgres...'; sleep 2; done"
                echo [CI] Postgres sudah READY ✅
                '''
            }
        }

        stage('Database Migration & Seeder (Testing)') {
            steps {
                bat '''
                echo [CI] migrate fresh + seed testing...
                docker-compose -f docker-compose.ci.yml exec -T app php artisan migrate:fresh --env=testing --force
                docker-compose -f docker-compose.ci.yml exec -T app php artisan db:seed --env=testing --class=UserSeeder --force
                '''
            }
        }

        stage('Unit Test + Coverage (CI)') {
            steps {
                bat '''
                echo [CI] running tests with coverage...

                docker-compose -f docker-compose.ci.yml exec -T app sh -c "mkdir -p storage/coverage/html storage/test-results"

                docker-compose -f docker-compose.ci.yml exec -T app sh -c "\
                XDEBUG_MODE=coverage php artisan test --env=testing \
                --log-junit storage/test-results/junit.xml \
                --coverage-clover storage/coverage/clover.xml \
                --coverage-html storage/coverage/html \
                "
                '''
            }
        }

        stage('Collect Coverage Report') {
            steps {
                bat '''
                echo [CI] Collect coverage report from container...

                FOR /F "tokens=*" %%i IN ('docker ps --format "{{.Names}}" ^| findstr app') DO set APP_CONTAINER=%%i
                echo [CI] Detected container: %APP_CONTAINER%

                rmdir /S /Q coverage 2>nul
                docker cp %APP_CONTAINER%:/var/www/storage/coverage ./coverage
                '''
            }
        }

        // stage('Code Quality - Sonar Scan') {
        //     steps {
        //         withCredentials([string(credentialsId: 'sonar-token', variable: 'SONAR_TOKEN')]) {
        //             bat '''
        //             echo [SONAR] Running Sonar Scanner...
        //             "C:\\ProgramData\\Jenkins\\.jenkins\\tools\\hudson.plugins.sonar.SonarRunnerInstallation\\sonar-scanner\\bin\\sonar-scanner.bat" ^
        //             -Dsonar.host.url=http://localhost:9000 ^
        //             -Dsonar.token=%SONAR_TOKEN% ^
        //             -Dsonar.projectKey=laravel-sembako ^
        //             -Dsonar.projectName=laravel-sembako ^
        //             -Dsonar.sources=app,resources ^
        //             -Dsonar.tests=tests ^
        //             -Dsonar.php.coverage.reportPaths=coverage/clover.xml
        //             '''
        //         }
        //     }
        // }

        stage('Code Quality - Sonar Scan') {
            steps {
                withSonarQubeEnv('sonarqube-local') {
                    bat '''
                    echo [SONAR] Running Sonar Scanner...
                    "C:\\ProgramData\\Jenkins\\.jenkins\\tools\\hudson.plugins.sonar.SonarRunnerInstallation\\sonar-scanner\\bin\\sonar-scanner.bat" ^
                    -Dsonar.projectKey=laravel-sembako ^
                    -Dsonar.projectName=laravel-sembako ^
                    -Dsonar.sources=app,resources ^
                    -Dsonar.tests=tests ^
                    -Dsonar.php.coverage.reportPaths=coverage/clover.xml
                    '''
                }
            }
        }


        stage("Quality Gate") {
            steps {
                timeout(time: 5, unit: 'MINUTES') {
                    waitForQualityGate abortPipeline: true
                }
            }
        }

        stage('Publish Coverage HTML') {
            steps {
                publishHTML(target: [
                    reportDir: 'coverage/html',
                    reportFiles: 'index.html',
                    reportName: 'Coverage Report',
                    keepAll: true,
                    alwaysLinkToLastBuild: true,
                    allowMissing: false
                ])
            }
        }

        stage('Collect Test Report') {
            steps {
                bat '''
                echo [CI] Collect junit test report from container...

                FOR /F "tokens=*" %%i IN ('docker ps --format "{{.Names}}" ^| findstr app') DO set APP_CONTAINER=%%i
                echo [CI] Detected container: %APP_CONTAINER%

                rmdir /S /Q test-results 2>nul
                mkdir test-results

                docker cp %APP_CONTAINER%:/var/www/storage/test-results/junit.xml ./test-results/junit.xml
                '''
            }
        }

        stage('Publish Test Result') {
            steps {
                junit 'test-results/junit.xml'
            }
        }

        stage('Stop CI Containers') {
            steps {
                bat '''
                echo [CI] Stop containers...
                docker-compose -f docker-compose.ci.yml down
                '''
            }
        }

        // ============================
        // BUILD IMAGE + PUSH
        // ============================
        stage('Build Docker Image') {
            environment {
                DOCKER_BUILDKIT = "1"
            }
            steps {
                bat '''
                echo [BUILD] Build docker image...
                docker build -t %DOCKER_IMAGE%:%BUILD_NUMBER% .
                docker tag %DOCKER_IMAGE%:%BUILD_NUMBER% %DOCKER_IMAGE%:latest
                '''
            }
        }

        stage('Security Scan (Trivy Docker)') {
            steps {
                bat '''
                echo [SECURITY] Export image -> image.tar (Windows safe)...
                docker save %DOCKER_IMAGE%:%BUILD_NUMBER% -o image.tar

                echo [SECURITY] Scan image.tar pakai Trivy (scan only, tidak menghentikan pipeline)...
                docker run --rm ^
                -v "%CD%:/work" ^
                aquasec/trivy:latest image ^
                --input /work/image.tar ^
                --no-progress ^
                --severity HIGH,CRITICAL

                echo [SECURITY] ✅ Scan selesai (pipeline lanjut).
                exit /b 0
                '''
            }
        }


        // stage('Generate Security Report (Trivy HTML)') {
        //     steps {
        //         bat '''
        //         echo [SECURITY] Buat folder report...
        //         if exist security-report rmdir /S /Q security-report
        //         mkdir security-report

        //         echo [SECURITY] Cek image.tar...
        //         if not exist image.tar (
        //             echo [SECURITY] ERROR: image.tar tidak ditemukan!
        //             exit /b 1
        //         )

        //         echo [SECURITY] Generate report JSON dari image.tar...
        //         docker run --rm ^
        //         -v "%WORKSPACE%:/work" ^
        //         aquasec/trivy:latest image ^
        //         --input /work/image.tar ^
        //         --severity HIGH,CRITICAL ^
        //         --ignore-unfixed ^
        //         --format json ^
        //         --output /work/security-report/trivy-report.json

        //         echo [SECURITY] Convert JSON -> HTML...
        //         docker run --rm ^
        //         -v "%WORKSPACE%:/work" ^
        //         aquasec/trivy:latest convert ^
        //         --format template ^
        //         --template "@/contrib/html.tpl" ^
        //         --input /work/security-report/trivy-report.json ^
        //         --output /work/security-report/trivy-report.html

        //         echo [SECURITY] ✅ Report siap: security-report/trivy-report.html
        //         '''
        //         archiveArtifacts artifacts: 'security-report/*', fingerprint: true
        //     }
        // }


        // stage('Publish Security Report (Trivy)') {
        //     steps {
        //         publishHTML(target: [
        //             reportDir: 'security-report',
        //             reportFiles: 'trivy-report.html',
        //             reportName: 'Security Scan Report (Trivy)',
        //             keepAll: true,
        //             alwaysLinkToLastBuild: true,
        //             allowMissing: false
        //         ])
        //     }
        // }


        stage('Push Image to Registry') {
            steps {
                timeout(time: 15, unit: 'MINUTES') {
                    withCredentials([usernamePassword(
                        credentialsId: 'dockerhub-creds',
                        usernameVariable: 'DOCKER_USER',
                        passwordVariable: 'DOCKER_PASS'
                    )]) {
                        script {
                            retry(3) {
                                bat '''
                                echo [PUSH] Logout Docker (clean session)...
                                docker logout

                                echo [PUSH] Login DockerHub...
                                echo %DOCKER_PASS% | docker login -u %DOCKER_USER% --password-stdin

                                echo [PUSH] Push image BUILD_NUMBER dulu...
                                docker push %DOCKER_IMAGE%:%BUILD_NUMBER%

                                echo [PUSH] Push image latest...
                                docker push %DOCKER_IMAGE%:latest
                                '''
                            }
                        }
                    }
                }
            }
        }

        // ============================
        // STAGING DEPLOY
        // ============================
        stage('Deploy Updated Image (Staging)') {
            steps {
                script {
                    retry(3) {
                        bat '''
                        echo [STAGING] Deploy pakai tag build number...

                        echo IMAGE_TAG=%BUILD_NUMBER% > .env.compose
                        type .env.compose

                        docker-compose --env-file .env.compose -f docker-compose.staging.yml down
                        docker-compose --env-file .env.compose -f docker-compose.staging.yml pull
                        docker-compose --env-file .env.compose -f docker-compose.staging.yml up -d --force-recreate
                        '''
                    }
                }
            }
        }

        stage('Clear Cache & Reload (Staging)') {
            steps {
                bat '''
                echo [STAGING] Clear cache Laravel + restart...
                docker-compose -f docker-compose.staging.yml exec -T app php artisan optimize:clear
                docker-compose -f docker-compose.staging.yml restart app webserver
                '''
            }
        }

        stage('Fix Storage Permission (Staging)') {
            steps {
                bat '''
                echo [STAGING] Fix folder + permission storage...
                docker-compose -f docker-compose.staging.yml exec -T app sh -c "mkdir -p /var/www/storage/framework/sessions /var/www/storage/framework/views /var/www/storage/framework/cache"
                docker-compose -f docker-compose.staging.yml exec -T app sh -c "chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache"
                docker-compose -f docker-compose.staging.yml exec -T app sh -c "chmod -R 775 /var/www/storage /var/www/bootstrap/cache"
                '''
            }
        }

        stage('Staging Setup (Migrate & Seed)') {
            steps {
                bat '''
                echo [STAGING] migrate + seed...
                docker-compose -f docker-compose.staging.yml exec -T app php artisan config:clear
                docker-compose -f docker-compose.staging.yml exec -T app php artisan storage:link
                docker-compose -f docker-compose.staging.yml exec -T app php artisan migrate --force
                docker-compose -f docker-compose.staging.yml exec -T app php artisan db:seed --class=UserSeeder --force
                '''
            }
        }

        stage('Health Check') {
            steps {
                bat '''
                echo [STAGING] Health check ke %STAGING_URL%%HEALTH_ENDPOINT% ...

                for /L %%i in (1,1,10) do (
                    echo [STAGING] Try %%i...
                    curl -f %STAGING_URL%%HEALTH_ENDPOINT% && exit /b 0
                    ping 127.0.0.1 -n 4 >nul
                )

                echo ❌ Health check gagal setelah 10 percobaan
                exit /b 1
                '''
            }
        }

        stage('Approve Production') {
            steps {
                input message: 'Deploy ke PRODUCTION?'
            }
        }

        stage('Deploy Updated Image (Production)') {
            steps {
                script {
                    withCredentials([file(credentialsId: 'ENV_PRODUCTION_FILE', variable: 'ENV_PROD_FILE')]) {

                        bat """
                        echo [PROD] Copy .env.production dari Jenkins Credentials...
                        copy /Y "%ENV_PROD_FILE%" ".env.production"

                        echo [PROD] Buat env tag image...
                        echo IMAGE_TAG=%BUILD_NUMBER% > .env.compose

                        echo [PROD] Down prod...
                        docker-compose --env-file .env.compose -f docker-compose.production.yml down

                        echo [PROD] Pull prod...
                        docker-compose --env-file .env.compose -f docker-compose.production.yml pull

                        echo [PROD] Up prod...
                        docker-compose --env-file .env.compose -f docker-compose.production.yml up -d --force-recreate
                        """
                    }
                }
            }
        }

        stage('Fix Storage Permission (Production)') {
            steps {
                bat '''
                echo [PROD] Fix folder + permission storage...
                docker-compose -f docker-compose.production.yml exec -T app sh -c "mkdir -p /var/www/storage/framework/sessions /var/www/storage/framework/views /var/www/storage/framework/cache"
                docker-compose -f docker-compose.production.yml exec -T app sh -c "chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache"
                docker-compose -f docker-compose.production.yml exec -T app sh -c "chmod -R 775 /var/www/storage /var/www/bootstrap/cache"
                '''
            }
        }

        stage('Production Setup (Migrate & Cache)') {
            steps {
                bat '''
                echo [PROD] Clear cache + migrate...
                docker-compose -f docker-compose.production.yml exec -T app php artisan optimize:clear
                docker-compose -f docker-compose.production.yml exec -T app php artisan storage:link
                docker-compose -f docker-compose.production.yml exec -T app php artisan migrate --force
                '''
            }
        }


        stage('Health Check (Production)') {
            steps {
                bat '''
                echo [PROD] Health check ke http://localhost:8001/health ...

                for /L %%i in (1,1,10) do (
                    echo [PROD] Try %%i...
                    curl -f http://localhost:8001/health && exit /b 0
                    ping 127.0.0.1 -n 4 >nul
                )

                echo ❌ Health check gagal setelah 10 percobaan
                exit /b 1
                '''
            }
        }
    }

    post {
        always {
            bat '''
            echo [INFO] Docker status staging:
            docker-compose -f docker-compose.staging.yml ps
            '''

            archiveArtifacts artifacts: 'coverage/**, test-results/**', fingerprint: true

            bat '''
            echo [CLEANUP] Hapus file scan sementara...
            del /F /Q image.tar 2>nul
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
