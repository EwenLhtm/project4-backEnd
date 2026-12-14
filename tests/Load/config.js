
import http from 'k6/http';

export const BASE_URL = 'http://localhost';

export const TEST_USER = {
    email: 'jDoe@gmail.com',
    password: 'jdoemdp127',
};

export const options = {
    vus: 10,
    duration: '30s',

    thresholds: {
        http_req_failed: ['rate<0.01'],
        http_req_duration: ['p(95)<1000'],
    },
};

/**
 * Authentification JWT
 */
export function authenticate() {
    const response = http.post(
        `${BASE_URL}/api/login`,
        JSON.stringify(TEST_USER),
        {
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
            },
        }
    );

    if (response.status !== 200) {
        throw new Error(
            `Authentification échouée : ${response.status} - ${response.body}`
        );
    }

    const data = JSON.parse(response.body);

    if (!data.token) {
        throw new Error('Aucun token JWT reçu.');
    }

    return data.token;
}

/**
 * Headers authentifiés
 */
export function authHeaders(token) {
    return {
        headers: {
            Authorization: `Bearer ${token}`,
            Accept: 'application/json',
        },
    };
}
