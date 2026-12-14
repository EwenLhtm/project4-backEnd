import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
    vus: 10,
    duration: '30s',
    thresholds: {
        http_req_duration: ['p(95)<500'], // 95% of requests should be below 500ms
        http_req_failed: ['rate<0.01'], // less than 1% of requests should fail
    },
};

const BASE_URL = 'http://localhost';

export default function () {
    const payload = JSON.stringify({
        email: 'jDoe@gmail.com',
        password: 'jdoemdp127',
    });

    const params = {
        headers: {
            'Content-Type': 'application/json',
        },
    };

    const response = http.post(
        `${BASE_URL}/api/login`,
        payload,
        params
    );

    check(response, {
        'Status 200': (r) => r.status === 200,
        'JWT token present': (r) => {
            try  {
                return JSON.parse(r.body).token;
            } catch (e) {
                return false;
            }
        }
    })

    sleep(1);
}