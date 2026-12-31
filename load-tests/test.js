cd ~
cat > test.js << 'EOF'
const USERS = 130;
const URL = 'http://web-alb-1488905171.us-east-1.elb.amazonaws.com/query2.php';
const METHOD = 'POST';
const FORM = { selection: 'Q1' };
const EXPECT = 'Bahrain';

import http from 'k6/http';
import { check, sleep } from 'k6';

export const options = { vus: USERS, duration: '10m' };

export default function () {
  const res = METHOD === 'POST' ? http.post(URL, FORM) : http.get(URL);
  check(res, {
    'status 200': (r) => r.status === 200,
    'has data': (r) => String(r.body).includes(EXPECT),
  });
  sleep(1);
}
EOF