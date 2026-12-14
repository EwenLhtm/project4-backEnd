import http from 'k6/http';
import { check, sleep } from 'k6';
import { authenticate, authHeaders, BASE_URL, options } from './config.js';

export { options };

export function setup() {
    const token = authenticate();

    return { token };
}

export default function (data) {
    const content = 'Contenu du test Project4 '.repeat(100); // 100 répétitions pour obtenir un contenu plus long

    const file = http.file(
        content,
        'test-k6.txt',
        'text/plain'
    );

    const payload = {
        file: file,
        expiration_time: '7',
    };

    const params = authHeaders(data.token);

    const response = http.post(
        `${BASE_URL}/api/upload`,
        payload,
        params
    );

    console.log(`Status : ${response.status}`);
    console.log(`Body : ${response.body}`);

    check(response, {
        'Upload réussi (200)': (r) => r.status === 200,
        'Réponse JSON valide': (r) => {
            try {
                JSON.parse(r.body);
                return true;
            } catch (e) {
                return false;
            }
        }
    });

    sleep(1);
}
