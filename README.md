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
