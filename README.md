# CryptoFlash

CryptoFlash is a crypto paper trading site we built for IT490. You make an account,
get $10,000 in fake money, and can buy and sell real coins at live prices, track your
portfolio and profit/loss, keep a watchlist, set price alerts, and read crypto news.

The whole thing is split across separate VMs that only talk to each other through
RabbitMQ. The website never touches the database directly, and only the DMZ talks to
the internet.

```
Browser -> Web server (Apache/PHP) <-> RabbitMQ <-> DB listener + MySQL
                                           ^
                                           |
                    DMZ (price + news collectors) <-> CoinGecko / RSS feeds
```

All the VMs are connected with Tailscale.

## What's in here

- [`frontend/`](frontend) - the website (pages, RabbitMQ client, styling). Has its own README.
- [`database/`](database) - the database listener and the table setup (`schema.sql`).
- [`crypto-collector/`](crypto-collector) - scripts that pull coin prices from CoinGecko every 5 min and news from RSS every 30 min.
- [`rabbitmq/`](rabbitmq) - how RabbitMQ is set up (vhost, exchanges, queues, firewall).

## Features

- Register / login with hashed passwords (bcrypt) and session keys stored in the database
- Market page with the top coins, search, and buy/sell with fake money
- Portfolio with total value and profit/loss
- Watchlist with buy/sell price alerts
- Notifications when alerts trigger or trades go through
- Crypto news feed
- HTTPS, and the site works on phones

## Environments

We have Dev, QA, and Prod copies of the system. Code gets packaged and moved
Dev -> QA -> Prod with our deployment scripts, and only versions that pass in QA go to Prod.
Prod has a standby frontend that can take over if the main one goes down.

## Team

- Mohammed Hammoudeh - frontend / web servers
- (add names) - RabbitMQ, DMZ, deployment
- (add names) - database
- (add names) - logging / QA

## QA

QA is basically a full copy of the whole system running on its own two VMs.

- **frontend-qa** (100.76.124.36) - the website, same as Dev with HTTPS
- **backend-qa** (100.99.240.22) - RabbitMQ, MySQL, the listener, and the collectors all on one VM

I set up RabbitMQ on backend-qa the same way as Dev (same vhost, exchanges and queues) so nothing in the code had to change, the frontend just points at a different IP. The database uses the same schema from the database folder.

The listener runs as a systemd service so it starts by itself when the VM boots and restarts if it crashes. If you want to see what it's doing run `sudo journalctl -u db-listener -f`.

The price and news collectors run on cron, prices every 5 min and news every 30. You can check if they're working with `cat ~/prices.log`.

For the firewall only SSH is open, and RabbitMQ only accepts connections from frontend-qa. MySQL isn't open at all since the listener is on the same machine.

To try it out go to `https://100.76.124.36`, make an account and buy something.

## Prod + standby

- **frontend-prod** - 100.105.94.75
- **frontend-prod-standby** - 100.75.150.86

The standby has a script running as a service that checks Prod every 10 seconds. If Prod doesn't respond 3 times in a row the standby turns its own Apache on and takes over, and when Prod comes back it turns itself off again.

## Logging

Every VM sends its logs through RabbitMQ to one central log on backend-qa, so you can see what the whole system is doing in one place instead of SSHing into each VM.

- The website logs failed logins, failed registrations, trades, and when the backend isn't responding
- `log_shipper.py` runs as a service on each VM and forwards that VM's own logs (Apache errors on the frontend, the db listener, RabbitMQ and the collectors on the backend)
- `log_listener.py` runs on backend-qa and writes everything to `/var/log/cryptoflash/central.log`

To watch it live: `sudo tail -f /var/log/cryptoflash/central.log`
