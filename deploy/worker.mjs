import { Container, getContainer } from '@cloudflare/containers';

export class RotaContainer extends Container {
    defaultPort = 8080;
    sleepAfter = '1m';

    constructor(ctx, env) {
        super(ctx, env);
        this.envVars = {
            APP_ENV: 'production',
            APP_DEBUG: 'false',
            APP_KEY: env.APP_KEY,
            DB_CONNECTION: 'pgsql',
            DB_URL: env.DB_URL,
            SESSION_DRIVER: 'database',
            SESSION_SECURE_COOKIE: 'true',
            CACHE_STORE: 'database',
            MAIL_MAILER: 'log',
            LOG_CHANNEL: 'stderr',
            ROTA_CENTRAL_PASSWORD: env.ROTA_CENTRAL_PASSWORD,
            ...(env.APP_URL ? { APP_URL: env.APP_URL } : {}),
        };
    }
}

export default {
    fetch(request, env) {
        if (!env.APP_KEY || !env.DB_URL || !env.ROTA_CENTRAL_PASSWORD) {
            return new Response('Publicação pendente. Configure os segredos do Worker.', { status: 503 });
        }
        const headers = new Headers(request.headers);
        headers.set('X-Forwarded-Proto', 'https');
        return getContainer(env.ROTA_CONTAINER, 'production').fetch(new Request(request, { headers }));
    },
};
