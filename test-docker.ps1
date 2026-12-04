docker compose --env-file .env.docker exec `
    -e APP_ENV=testing `
    -e DB_CONNECTION=sqlite `
    -e DB_DATABASE=:memory: `
    -e DB_URL= `
    -e SESSION_DRIVER=array `
    -e CACHE_STORE=array `
    -e MAIL_MAILER=array `
    -e BROADCAST_CONNECTION=null `
    -e QUEUE_CONNECTION=sync `
    app php vendor/bin/pest

exit $LASTEXITCODE