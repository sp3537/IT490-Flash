# Frontend (web server)

This is the website part of CryptoFlash. It runs on Apache with PHP. The site never
touches the database itself, everything goes through RabbitMQ to the database listener
and the listener sends back the answer.

## The pages

- `login.php` / `register.php` - login and sign up. Login gets a session key back from the backend and saves it.
- `home.php` - dashboard after you log in. Shows your portfolio totals, some of your watchlist, and recent news.
- `market.php` - list of coins with price, 24h change and market cap. You can search, buy/sell, and add coins to your watchlist from here.
- `coin.php` - page for one coin with a price history chart, plus trade and alert forms.
- `portfolio.php` - your cash, what coins you own, total value, profit/loss, and your trade history.
- `watchlist.php` - coins you're watching, and where you set buy/sell price alerts.
- `news.php` - crypto news from the RSS feeds.
- `settings.php` - turn email/text notifications on or off.
- `logout.php` - logs you out.

## Other files

- `rmq.php` - this is what actually sends stuff to RabbitMQ. We originally used the example library from class but it kept getting stuck, so I rewrote it. Now every request gets its own reply queue and it times out after 15 seconds instead of loading forever.
- `auth.php` / `common.php` - every page that needs you logged in checks your session key with the backend first. If it's not valid you get sent back to login.
- `action.php` - all the forms (buy, sell, watchlist, alerts, settings) post here, it sends the request and sends you back to the page you were on.
- `helpers.php`, `nav.php`, `style.css` - shared layout stuff, the nav bar, and the styling (including the phone layout).
- `testRabbitMQ.ini` - which RabbitMQ server to connect to. Every environment has its own copy of this so don't overwrite it when deploying.

## Our frontend VMs

| VM | Environment | IP |
|---|---|---|
| it490 | Dev | 100.85.120.3 |
| frontend-qa | QA | 100.76.124.36 |
| frontend-prod | Prod | 100.105.94.75 |
| frontend-prod-standby | Prod standby | 100.75.150.86 |

## How I set up each one

1. Installed Apache and PHP: `sudo apt install apache2 php libapache2-mod-php php-amqp -y`
2. Put the files in `/var/www/html`
3. Changed `testRabbitMQ.ini` to point at that environment's RabbitMQ
4. Made a self-signed SSL cert with openssl, turned on the ssl and rewrite modules, and made http redirect to https
5. Set the session cookie to secure and httponly in php.ini
6. `sudo systemctl enable apache2` so it starts on boot
7. Firewall only allows 22, 80 and 443

## If something breaks

- "Backend not responding" means RabbitMQ or the listener is down, or the RabbitMQ firewall isn't allowing this VM. `nc -zv -w 5 <rabbitmq ip> 5672` tells you if you can reach it.
- Blank page means a PHP error, check `sudo tail /var/log/apache2/error.log`
- "Unknown action" means the listener doesn't handle that request yet
- If you can't reach the other VMs run `tailscale status`, if it says expired just run `sudo tailscale up` again
