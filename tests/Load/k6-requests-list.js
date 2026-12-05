// Навантажувальний сценарій (розділ 5.6): вхід -> список заявок із фільтром -> картка заявки.
// Запуск: k6 run -e BASE_URL=http://127.0.0.1:8000 -e VUS=10 tests/Load/k6-requests-list.js
// Перед запуском: php artisan migrate --seed (демонстраційні облікові записи з README).
import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = {
  scenarios: { list: { executor: 'constant-vus', vus: Number(__ENV.VUS || 10), duration: __ENV.DURATION || '3m', gracefulStop: '10s' } },
  thresholds: { http_req_duration: ['p(95)<800'], http_req_failed: ['rate<0.01'] }, // навчальні пороги NFR-PERF-01
};
const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000';

export default function () {
  const jar = http.cookieJar();
  const loginPage = http.get(`${BASE}/login`);
  const token = loginPage.html().find('input[name=_token]').first().attr('value');
  const login = http.post(`${BASE}/login`, { _token: token, email: 'receptionist@example.test', password: 'demo-password-2026!' });
  check(login, { 'вхід успішний': (r) => r.status === 200 });
  const list = http.get(`${BASE}/requests?status=in_progress`);
  check(list, { 'список 200': (r) => r.status === 200 });
  const card = http.get(`${BASE}/requests/1`);
  check(card, { 'картка 200': (r) => r.status === 200 });
  sleep(1);
}
