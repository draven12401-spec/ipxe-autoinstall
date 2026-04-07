import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 
                    'resources/js/app.js',
                    'resources/js/ks-partition.js'],
            refresh: true,
            detectTls: false, // HTTPS 감지 비활성화
        }),
        vue(),
    ],
    server: {
        host: '0.0.0.0', // 모든 네트워크 인터페이스에서 접근 가능
        port: 5173,
        strictPort: true,
        cors: {
            origin: '*', // 모든 origin 허용
            methods: ['GET', 'HEAD', 'PUT', 'PATCH', 'POST', 'DELETE', 'OPTIONS'],
            credentials: false,
        },
        hmr: {
            host: '192.168.211.140', // HMR도 같은 호스트에서 동작하도록
            protocol: 'http',
        },
    },
});
