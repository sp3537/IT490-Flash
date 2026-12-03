import os
import json
import socket
import time
from datetime import datetime

import pika

RABBITMQ_HOST = os.environ.get("RABBITMQ_HOST", "localhost")
RABBITMQ_USER = os.environ.get("RABBITMQ_USER", "listener")
RABBITMQ_PASSWORD = os.environ.get("RABBITMQ_PASSWORD", "CHANGE_ME")
RABBITMQ_VHOST = os.environ.get("RABBITMQ_VHOST", "shlok")

EXCHANGE = "logExchange"
QUEUE = os.environ.get("LOG_QUEUE", "logQueue." + socket.gethostname())
LOG_FILE = os.environ.get("LOG_FILE", "/var/log/cryptoflash/central.log")


def write_line(entry):
    when = entry.get("time") or datetime.now().strftime("%Y-%m-%d %H:%M:%S")
    host = entry.get("host", "unknown")
    source = entry.get("source", "app")
    level = str(entry.get("level", "info")).upper()
    message = str(entry.get("message", "")).replace("\n", " ").strip()
    line = f"{when} [{level:<7}] {host}/{source}: {message}"
    with open(LOG_FILE, "a") as f:
        f.write(line + "\n")
    print(line, flush=True)


def on_message(ch, method, properties, body):
    try:
        entry = json.loads(body.decode())
        if not isinstance(entry, dict):
            entry = {"message": str(entry)}
    except Exception:
        entry = {"level": "warning", "message": "unreadable log message: " + body.decode(errors="replace")}
    try:
        write_line(entry)
    except Exception as error:
        print("could not write log line:", error, flush=True)
    ch.basic_ack(delivery_tag=method.delivery_tag)


def main():
    os.makedirs(os.path.dirname(LOG_FILE), exist_ok=True)
    credentials = pika.PlainCredentials(RABBITMQ_USER, RABBITMQ_PASSWORD)
    params = pika.ConnectionParameters(
        host=RABBITMQ_HOST, virtual_host=RABBITMQ_VHOST,
        credentials=credentials, heartbeat=60
    )
    while True:
        try:
            connection = pika.BlockingConnection(params)
            channel = connection.channel()
            channel.exchange_declare(EXCHANGE, "topic", durable=True)
            channel.queue_declare(QUEUE, durable=True)
            channel.queue_bind(QUEUE, EXCHANGE, "log.#")
            channel.basic_consume(queue=QUEUE, on_message_callback=on_message)
            print(f"Log listener running, writing to {LOG_FILE}", flush=True)
            channel.start_consuming()
        except KeyboardInterrupt:
            break
        except pika.exceptions.AMQPError as error:
            print(f"Lost connection to RabbitMQ ({error.__class__.__name__}), retrying in 5 seconds", flush=True)
            time.sleep(5)


if __name__ == "__main__":
    main()
