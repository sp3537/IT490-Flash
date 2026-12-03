# CryptoFlash Frontend

The frontend is the website users see. It runs on Apache + PHP on the web server VMs.
It never talks to the database directly. Every request goes through RabbitMQ to the
database listener, and the listener sends the answer back.

## Pages

| File | What it does |
|---|---|
| `login.php` | Login form. Sends `login` to the backend and saves the session key it gets back. |
| `register.php` | Create account form. Sends `register` to the backend. |
| `home.php` | Dashboard with portfolio totals, the top of the watchlist, and latest news. |
| `market.php` | Top coins with price, 24h change, market cap, search, buy/sell, and "+ Watch". |
| `coin.php` | One coin's details, a price history chart, a trade form, and an alert form. |
| `portfolio.php` | Cash, coin holdings, total value, profit/loss, and trade history. |
| `watchlist.php` | Watched coins, buy/sell alerts, and the list of alerts. |
| `news.php` | Crypto news pulled from RSS feeds. |
| `settings.php` | Email and text notification settings. |
| `logout.php` | Ends the session and goes back to login. |
| `index.php` | Sends visitors to the login page. |

## Shared files

| File | What it does |
|---|---|
| `rmq.php` | Sends a request to RabbitMQ and waits for the reply. Each request gets its own reply queue and gives up after 15 seconds so pages never hang. |
| `auth.php` | `requireLogin()` checks the session key with the backend (`validate_session`) on every protected page. |
| `common.php` | Starts the session and runs the login check. Every protected page includes it. |
| `helpers.php` | Formatting, page layout, and the buy/sell and button forms. |
| `action.php` | Every form posts here (buy, sell, watchlist, alerts, settings), then it redirects back. |
| `nav.php` | The nav bar, highlights the current page. |
| `style.css` | All styling, including the phone layout. |
| `testRabbitMQ.ini` | Which RabbitMQ server, vhost, exchange, and queue to use. **Each environment has its own copy.** |

## Message format

Requests are JSON with a `type`, plus `sessionKey` once logged in:

```json
{"type": "buy", "sessionKey": "...", "coin_id": "bitcoin", "amount": 0.05}
```

Replies always have `success` and `message`, plus any data:

```json
{"success": true, "message": "Bought 0.05 BTC", "cash": 6649.99}
```

## Environments

| VM | Environment | Tailscale IP |
|---|---|---|
| it490 | Dev | 100.85.120.3 |
| frontend-qa | QA | 100.76.124.36 |
| frontend-prod | Prod | 100.105.94.75 |
| frontend-prod-standby | Prod standby | 100.75.150.86 |

Each frontend points at its own environment's RabbitMQ in `testRabbitMQ.ini`.
Deployments copy the `.php` files and `style.css` only. They should never overwrite
`testRabbitMQ.ini`.

## Setting up a frontend VM

1. Install packages:
   ```
   sudo apt install apache2 php libapache2-mod-php php-amqp -y
   ```
2. Copy the files into `/var/www/html`.
3. Edit `/var/www/html/testRabbitMQ.ini` with that environment's RabbitMQ IP and login.
4. HTTPS with a self-signed certificate:
   ```
   sudo mkdir -p /etc/apache2/ssl
   sudo openssl req -x509 -nodes -days 365 -newkey rsa:2048 \
     -keyout /etc/apache2/ssl/cryptoflash.key -out /etc/apache2/ssl/cryptoflash.crt \
     -subj "/CN=<hostname>" -addext "subjectAltName=DNS:localhost,IP:127.0.0.1,IP:<vm ip>"
   sudo a2enmod ssl rewrite
   sudo a2ensite default-ssl 000-default
   ```
   Point `SSLCertificateFile` and `SSLCertificateKeyFile` in `default-ssl.conf` at the new
   files, and add a rewrite rule in `000-default.conf` that redirects http to https.
5. Secure cookies in `/etc/php/*/apache2/php.ini`:
   ```
   session.cookie_secure = 1
   session.cookie_httponly = 1
   ```
6. Start on boot:
   ```
   sudo systemctl enable --now apache2
   ```
7. Firewall:
   ```
   sudo ufw default deny incoming
   sudo ufw allow 22/tcp
   sudo ufw allow 80/tcp
   sudo ufw allow 443/tcp
   sudo ufw enable
   ```

## Troubleshooting

- **"Backend not responding"**: RabbitMQ or the database listener is down, or this VM's IP
  isn't allowed through the RabbitMQ firewall. Test with `nc -zv -w 5 <rabbitmq ip> 5672`.
- **Blank page**: PHP error. Check `sudo tail /var/log/apache2/error.log`.
- **"Unknown action"**: the listener doesn't handle that request type yet.
- **Can't reach other VMs**: check `tailscale status`. If this VM says expired or logged out,
  run `sudo tailscale up`.
